<?php

/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Helper;

use Avenyra\GraphQlLogger\Api\LoggerInterface;
use Avenyra\GraphQlLogger\Logger\Logger as GraphQlLogger;

class Logger
{
    /**
     * @param GraphQlLogger $logger
     */
    public function __construct(
        private readonly GraphQlLogger $logger
    ) {
    }

    /**
     * @param array $queryDetails
     * @return void
     */
    public function log(array $queryDetails): void
    {
        $formattedData = $this->formatQueryDetails($queryDetails);
        $this->logger->debug($formattedData);
    }

    /**
     * Format query details into a readable string
     *
     * @param array $queryDetails
     * @return string
     */
    private function formatQueryDetails(array $queryDetails): string
    {
        $lines = [];
        $lines[] = '';
        $lines[] = sprintf('Trace ID : %s', $queryDetails[LoggerInterface::TRACE_ID] ?? 'N/A');
        $lines[] = sprintf('Client IP : %s', $queryDetails[LoggerInterface::CLIENT_IP] ?? 'N/A');
        $lines[] = sprintf(
            'Top Level Operation Name : %s',
            $queryDetails[LoggerInterface::TOP_LEVEL_OPERATION_NAME] ?? 'N/A'
        );
        $lines[] = sprintf(
            'Operation Names : %s',
            $queryDetails[LoggerInterface::OPERATION_NAMES] ?? 'N/A'
        );
        $lines[] = sprintf(
            'Store : %s',
            $queryDetails[LoggerInterface::STORE_HEADER] ?? 'N/A'
        );
        $lines[] = sprintf(
            'Method : %s',
            $queryDetails[LoggerInterface::HTTP_METHOD] ?? 'N/A'
        );
        $lines[] = sprintf(
            'HTTP Status : %s',
            $queryDetails[LoggerInterface::HTTP_STATUS] ?? 'N/A'
        );
        $lines[] = sprintf(
            'Duration (ms) : %s',
            $queryDetails[LoggerInterface::DURATION_MS] ?? 'N/A'
        );
        $lines[] = sprintf(
            'URL : %s',
            $queryDetails[LoggerInterface::REQUEST_URL] ?? 'N/A'
        );
        $lines[] = 'Request Headers :';
        $lines[] = $queryDetails[LoggerInterface::REQUEST_HEADERS] ?? '{}';
        $lines[] = 'Request Body :';
        $lines[] = $queryDetails[LoggerInterface::QUERY] ?? 'N/A';
        $lines[] = '';
        $lines[] = 'Request Variables :';
        $lines[] = !empty($queryDetails[LoggerInterface::VARIABLES])
            ? $queryDetails[LoggerInterface::VARIABLES]
            : '{}';
        $lines[] = 'Response Headers :';
        $lines[] = $queryDetails[LoggerInterface::RESPONSE_HEADERS] ?? '{}';
        $lines[] = 'Response Body :';
        $lines[] = $queryDetails[LoggerInterface::RESPONSE_BODY] ?? 'N/A';

        return implode(PHP_EOL, $lines);
    }
}
