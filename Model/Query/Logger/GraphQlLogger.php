<?php

/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Model\Query\Logger;

use Avenyra\GraphQlLogger\Api\LoggerInterface;
use Avenyra\GraphQlLogger\Helper\Config as LoggerConfig;
use Avenyra\GraphQlLogger\Helper\Logger;
use Avenyra\GraphQlLogger\Model\Config\Source\LogStorage;
use Avenyra\GraphQlLogger\Model\ResourceModel\GraphQlLog as GraphQlLogResource;
use Magento\Framework\MessageQueue\PublisherInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface as PsrLoggerInterface;

class GraphQlLogger implements LoggerInterface
{
    private const string QUEUE_TOPIC = 'av.graphql.log.save';

    /**
     * @param LoggerConfig $loggerConfig
     * @param Logger $logger
     * @param GraphQlLogResource $graphQlLogResource
     * @param PublisherInterface $publisher
     * @param SerializerInterface $serializer
     * @param PsrLoggerInterface $psrLogger
     */
    public function __construct(
        private readonly LoggerConfig $loggerConfig,
        private readonly Logger $logger,
        private readonly GraphQlLogResource $graphQlLogResource,
        private readonly PublisherInterface $publisher,
        private readonly SerializerInterface $serializer,
        private readonly PsrLoggerInterface $psrLogger
    ) {
    }

    /**
     * Execute logger to record GraphQL query details
     *
     * @param array $queryDetails
     * @return void
     */
    public function execute(array $queryDetails): void
    {
        if (!$this->loggerConfig->isLoggerEnabled() || ($queryDetails[LoggerInterface::HTTP_METHOD] ?? '') === 'GET') {
            return;
        }
        $this->persistLog($queryDetails);
    }

    /**
     * Execute logger to record cached GraphQL query details
     *
     * @param array $queryDetails
     * @return void
     */
    public function logCachedQuery(array $queryDetails): void
    {
        if (!$this->loggerConfig->isLoggerEnabled() || !$this->loggerConfig->isCachedRequestLoggerEnabled()) {
            return;
        }
        $this->persistLog($queryDetails);
    }

    /**
     * Filter, sample, and persist log to configured storage with circuit breaker
     *
     * @param array $queryDetails
     * @return void
     */
    private function persistLog(array $queryDetails): void
    {
        try {
            if (!$this->shouldLogOperation($queryDetails)
                || !$this->shouldLogIp($queryDetails)
                || !$this->shouldLogAuthToken($queryDetails)
                || !$this->shouldSample($queryDetails)
            ) {
                return;
            }

            $storage = $this->loggerConfig->getLogStorage();

            if ($storage === LogStorage::STORAGE_FILE || $storage === LogStorage::STORAGE_BOTH) {
                $this->logger->log($queryDetails);
            }

            if ($storage === LogStorage::STORAGE_DATABASE || $storage === LogStorage::STORAGE_BOTH) {
                $dbRow = $this->mapToDbRow($queryDetails);
                if ($this->loggerConfig->isAsyncEnabled()) {
                    $this->publisher->publish(self::QUEUE_TOPIC, $this->serializer->serialize($dbRow));
                } else {
                    $this->graphQlLogResource->insertLog($dbRow);
                }
            }
        } catch (\Throwable $e) {
            // Circuit breaker: never let logging failures break GraphQL responses
            $this->psrLogger->error('GraphQlLogger failed: ' . $e->getMessage());
        }
    }

    /**
     * Check if operation should be logged based on Track All Operations & Operations to Watch
     *
     * @param array $queryDetails
     * @return bool
     */
    private function shouldLogOperation(array $queryDetails): bool
    {
        if ($this->loggerConfig->isTrackAllOperations()) {
            return true;
        }

        $watched = $this->loggerConfig->getOperationsToWatch();
        if (empty($watched)) {
            return false;
        }

        $topLevel = trim((string)($queryDetails[LoggerInterface::TOP_LEVEL_OPERATION_NAME] ?? ''));
        if ($topLevel !== '' && in_array($topLevel, $watched, true)) {
            return true;
        }

        $operationNames = (string)($queryDetails[LoggerInterface::OPERATION_NAMES] ?? '');
        if ($operationNames !== '') {
            $names = array_map('trim', explode(',', $operationNames));
            if (!empty(array_intersect($names, $watched))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if client IP is allowed when IP-based logging is enabled
     *
     * @param array $queryDetails
     * @return bool
     */
    private function shouldLogIp(array $queryDetails): bool
    {
        if (!$this->loggerConfig->isIpFilteringEnabled()) {
            return true;
        }

        $allowedIps = $this->loggerConfig->getAllowedIps();
        if (empty($allowedIps)) {
            return false;
        }

        $clientIp = trim((string)($queryDetails[LoggerInterface::CLIENT_IP] ?? ''));
        return $clientIp !== '' && in_array($clientIp, $allowedIps, true);
    }

    /**
     * Check if Authorization Bearer token matches configured tokens
     *
     * @param array $queryDetails
     * @return bool
     */
    private function shouldLogAuthToken(array $queryDetails): bool
    {
        if (!$this->loggerConfig->isAuthFilteringEnabled()) {
            return true;
        }

        $allowedTokens = $this->loggerConfig->getAllowedAuthTokens();
        if (empty($allowedTokens)) {
            return false;
        }

        $rawToken = (string)($queryDetails[LoggerInterface::RAW_AUTH_TOKEN] ?? '');
        if ($rawToken === '') {
            return false;
        }

        foreach ($allowedTokens as $allowed) {
            if (hash_equals($allowed, $rawToken)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if request should be sampled
     *
     * @param array $queryDetails
     * @return bool
     */
    private function shouldSample(array $queryDetails): bool
    {
        if ($this->loggerConfig->isAlwaysLogErrors()) {
            $httpStatus = (int)($queryDetails[LoggerInterface::HTTP_STATUS] ?? 200);
            $responseBody = (string)($queryDetails[LoggerInterface::RESPONSE_BODY] ?? '');
            if ($httpStatus >= 400 || str_contains($responseBody, '"errors"')) {
                return true;
            }
        }

        $rate = $this->loggerConfig->getSamplingRate();
        if ($rate >= 100) {
            return true;
        }

        return random_int(1, 100) <= $rate;
    }

    /**
     * Map query details to av_graphql_log table columns
     *
     * @param array $queryDetails
     * @return array
     */
    private function mapToDbRow(array $queryDetails): array
    {
        return [
            'trace_id' => $queryDetails[LoggerInterface::TRACE_ID] ?? null,
            'client_ip' => $queryDetails[LoggerInterface::CLIENT_IP] ?? null,
            'top_level_operation_name' => $queryDetails[LoggerInterface::TOP_LEVEL_OPERATION_NAME] ?? null,
            'operation_names' => $queryDetails[LoggerInterface::OPERATION_NAMES] ?? null,
            'store_code' => $queryDetails[LoggerInterface::STORE_HEADER] ?? null,
            'http_method' => $queryDetails[LoggerInterface::HTTP_METHOD] ?? null,
            'http_status' => $queryDetails[LoggerInterface::HTTP_STATUS] ?? null,
            'duration_ms' => $queryDetails[LoggerInterface::DURATION_MS] ?? null,
            'request_url' => $queryDetails[LoggerInterface::REQUEST_URL] ?? null,
            'request_headers' => $queryDetails[LoggerInterface::REQUEST_HEADERS] ?? null,
            'request_body' => $queryDetails[LoggerInterface::QUERY] ?? null,
            'request_variables' => $queryDetails[LoggerInterface::VARIABLES] ?? null,
            'response_headers' => $queryDetails[LoggerInterface::RESPONSE_HEADERS] ?? null,
            'response_body' => $queryDetails[LoggerInterface::RESPONSE_BODY] ?? null,
        ];
    }
}
