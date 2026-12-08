<?php

/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Plugin;

use Avenyra\GraphQlLogger\Api\LoggerInterface;
use Avenyra\GraphQlLogger\Helper\Config as LoggerConfig;
use Avenyra\GraphQlLogger\Model\Sanitizer\DataRedactor;
use Avenyra\GraphQlLogger\Model\Sanitizer\PayloadTruncator;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\GraphQl\Schema;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\GraphQl\Helper\Query\Logger\LogData;

class PrepareLoggerData
{
    /**
     * @param LoggerConfig $loggerConfig
     * @param DataRedactor $dataRedactor
     * @param PayloadTruncator $payloadTruncator
     */
    public function __construct(
        private readonly LoggerConfig $loggerConfig,
        private readonly DataRedactor $dataRedactor,
        private readonly PayloadTruncator $payloadTruncator,
        private readonly RemoteAddress $remoteAddress
    ) {
    }

    /**
     * Add custom data to log data after it's prepared
     *
     * @param LogData $subject
     * @param array $result
     * @param RequestInterface $request
     * @param array $data
     * @param Schema|null $schema
     * @param HttpResponse|null $response
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetLogData(
        LogData $subject,
        array $result,
        RequestInterface $request,
        array $data,
        ?Schema $schema,
        ?HttpResponse $response
    ): array {
        if (!$this->loggerConfig->isLoggerEnabled()) {
            return $result;
        }

        $maxBytes = $this->loggerConfig->getMaxPayloadBytes();

        $requestUrl = method_exists($request, 'getUriString')
            ? $request->getUriString()
            : '';
        $result[LoggerInterface::REQUEST_URL] = $this->stripQueryParam($requestUrl);

        $rawQuery = isset($data['query']) ? $this->dataRedactor->redactPatterns((string)$data['query']) : '';
        $result[LoggerInterface::QUERY] = $this->payloadTruncator->truncate($rawQuery, $maxBytes);

        $result[LoggerInterface::VARIABLES] = null;
        if (isset($data['variables']) && is_array($data['variables'])) {
            $redactedVars = $this->dataRedactor->redactArray($data['variables']);
            $encodedVars = json_encode($redactedVars, JSON_PRETTY_PRINT) ?: '{}';
            $result[LoggerInterface::VARIABLES] = $this->payloadTruncator->truncate($encodedVars, $maxBytes);
        }

        $result[LoggerInterface::REQUEST_HEADERS] = $this->extractRequestHeaders($request);
        $result[LoggerInterface::TRACE_ID] = $this->extractTraceId($request);
        $result[LoggerInterface::CLIENT_IP] = $this->remoteAddress->getRemoteAddress();
        $result[LoggerInterface::RAW_AUTH_TOKEN] = $this->extractRawAuthToken($request);
        $result[LoggerInterface::HTTP_STATUS] = $response?->getHttpResponseCode();
        $result[LoggerInterface::RESPONSE_HEADERS] = $this->extractResponseHeaders($response);

        $rawResponseBody = $response !== null ? $this->dataRedactor->redactPatterns((string)$response->getContent()) : null;
        $result[LoggerInterface::RESPONSE_BODY] = $this->payloadTruncator->truncate($rawResponseBody, $maxBytes);

        if (!isset($result[LoggerInterface::DURATION_MS]) && isset($_SERVER['REQUEST_TIME_FLOAT'])) {
            $result[LoggerInterface::DURATION_MS] = (int)round((microtime(true) - (float)$_SERVER['REQUEST_TIME_FLOAT']) * 1000);
        }

        return $result;
    }

    /**
     * Strip query string from request URL
     *
     * @param string $url
     * @return string
     */
    private function stripQueryParam(string $url): string
    {
        if ($url === '' || !str_contains($url, '?')) {
            return $url;
        }

        return explode('?', $url, 2)[0];
    }

    /**
     * @param RequestInterface $request
     * @return string
     */
    private function extractRequestHeaders(RequestInterface $request): string
    {
        if (!$request instanceof HttpRequest) {
            return '{}';
        }

        $headers = [];
        try {
            foreach ($request->getHeaders() as $header) {
                $headers[$header->getFieldName()] = $header->getFieldValue();
            }
        } catch (\Throwable) {
            foreach ($_SERVER as $key => $value) {
                if (str_starts_with((string)$key, 'HTTP_')) {
                    $name = str_replace('_', '-', ucwords(strtolower(substr((string)$key, 5)), '_'));
                    $headers[$name] = (string)$value;
                }
            }
        }

        return json_encode($this->dataRedactor->redactHeaders($headers), JSON_PRETTY_PRINT) ?: '{}';
    }

    /**
     * @param HttpResponse|null $response
     * @return string
     */
    private function extractResponseHeaders(?HttpResponse $response): string
    {
        if ($response === null) {
            return '{}';
        }

        $headers = [];
        try {
            foreach ($response->getHeaders() as $header) {
                $headers[$header->getFieldName()] = $header->getFieldValue();
            }
        } catch (\Throwable) {
            return '{}';
        }

        return json_encode($this->dataRedactor->redactHeaders($headers), JSON_PRETTY_PRINT) ?: '{}';
    }

    /**
     * Extract raw Authorization token (transient, never persisted)
     *
     * @param RequestInterface $request
     * @return string
     */
    private function extractRawAuthToken(RequestInterface $request): string
    {
        if (!$request instanceof HttpRequest) {
            return '';
        }

        $auth = $request->getHeader('Authorization');
        if (!is_string($auth) || $auth === '') {
            return '';
        }

        if (stripos($auth, 'Bearer ') === 0) {
            return trim(substr($auth, 7));
        }

        return trim($auth);
    }

    /**
     * @param RequestInterface $request
     * @return string
     */
    private function extractTraceId(RequestInterface $request): string
    {
        if ($request instanceof HttpRequest) {
            $header = $request->getHeader('X-Request-Id');
            if (is_string($header) && $header !== '') {
                return substr($header, 0, 64);
            }
        }
        return bin2hex(random_bytes(8));
    }
}
