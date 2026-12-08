<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Cron;

use Avenyra\GraphQlLogger\Helper\Config as LoggerConfig;
use Avenyra\GraphQlLogger\Model\ResourceModel\GraphQlLog as GraphQlLogResource;
use Psr\Log\LoggerInterface;

class CleanLogs
{
    /**
     * @param LoggerConfig $loggerConfig
     * @param GraphQlLogResource $graphQlLogResource
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly LoggerConfig $loggerConfig,
        private readonly GraphQlLogResource $graphQlLogResource,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Clean expired GraphQL logs in batches
     *
     * @return void
     */
    public function execute(): void
    {
        $days = $this->loggerConfig->getLogRetentionDays();
        if ($days <= 0) {
            return;
        }

        try {
            $deleted = $this->graphQlLogResource->deleteOlderThanBatch($days);
            if ($deleted > 0) {
                $this->logger->info(sprintf('Avenyra_GraphQlLogger: Cleaned %d expired log records.', $deleted));
            }
        } catch (\Throwable $e) {
            $this->logger->error('Avenyra_GraphQlLogger: Failed to clean logs: ' . $e->getMessage());
        }
    }
}
