<?php

/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Plugin;

use Avenyra\GraphQlLogger\Api\LoggerInterface;
use Avenyra\GraphQlLogger\Model\Query\Logger\GraphQlLogger;
use GraphQL\Error\SyntaxError;
use Magento\Framework\App\FrontControllerInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\Fields as QueryFields;
use Magento\Framework\GraphQl\Query\QueryParser;
use Magento\Framework\GraphQl\Schema\SchemaGeneratorInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\GraphQl\Helper\Query\Logger\LogData;

class LogCachedGraphQlRequests
{
    /**
     * @var QueryParser
     */
    private QueryParser $queryParser;

    /**
     * @param SerializerInterface $jsonSerializer
     * @param LogData $logDataHelper
     * @param SchemaGeneratorInterface $schemaGenerator
     * @param GraphQlLogger $graphQlLogger
     * @param QueryFields $queryFields
     * @param QueryParser|null $queryParser
     */
    public function __construct(
        private readonly SerializerInterface $jsonSerializer,
        private readonly LogData $logDataHelper,
        private readonly SchemaGeneratorInterface $schemaGenerator,
        private readonly GraphQlLogger $graphQlLogger,
        private readonly QueryFields $queryFields,
        ?QueryParser $queryParser = null
    ) {
        $this->queryParser = $queryParser ?: ObjectManager::getInstance()->get(QueryParser::class);
    }

    /**
     * Plugin to log cached GraphQL requests with response data
     *
     * @param FrontControllerInterface $subject
     * @param \Closure $proceed
     * @param RequestInterface $request
     * @return mixed
     * @throws GraphQlInputException
     * @throws SyntaxError
     */
    public function aroundDispatch(
        FrontControllerInterface $subject,
        \Closure $proceed,
        RequestInterface $request
    ): mixed {
        $startTime = hrtime(true);
        $response = $proceed($request);

        if ($request->isGet()) {
            $data = $this->getDataFromRequest($request);
            $query = $data['query'] ?? '';

            if (!str_contains($query, 'IntrospectionQuery')) {
                $parsedQuery = $this->queryParser->parse($query);
                $data['parsedQuery'] = $parsedQuery;

                $this->queryFields->setQuery($parsedQuery, $data['variables'] ?? null);
                $schema = $this->schemaGenerator->generate();

                $httpResponse = $response instanceof HttpResponse ? $response : null;
                $queryInformation = $this->logDataHelper->getLogData($request, $data, $schema, $httpResponse);
                $queryInformation[LoggerInterface::DURATION_MS] = (int)round((hrtime(true) - $startTime) / 1_000_000);
                $this->graphQlLogger->logCachedQuery($queryInformation);
            }
        }

        return $response;
    }

    /**
     * Get data from request body or query string
     *
     * @param RequestInterface $request
     * @return array
     * @throws GraphQlInputException
     */
    private function getDataFromRequest(RequestInterface $request): array
    {
        $data = [];
        try {
            /** @var Http $request */
            if ($request->isPost()) {
                $data = $request->getContent() ? $this->jsonSerializer->unserialize($request->getContent()) : [];
            } elseif ($request->isGet()) {
                $data = $request->getParams();
                $data['variables'] = !empty($data['variables']) && is_string($data['variables'])
                    ? $this->jsonSerializer->unserialize($data['variables'])
                    : null;
            }
        } catch (\InvalidArgumentException $e) {
            throw new GraphQlInputException(__('Unable to parse the request.'), $e);
        }

        return $data;
    }
}
