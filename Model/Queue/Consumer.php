<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Model\Queue;

use Avenyra\GraphQlLogger\Model\ResourceModel\GraphQlLog as GraphQlLogResource;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;

class Consumer
{
    /**
     * @param GraphQlLogResource $graphQlLogResource
     * @param SerializerInterface $serializer
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly GraphQlLogResource $graphQlLogResource,
        private readonly SerializerInterface $serializer,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Process queued GraphQL log payload
     *
     * @param string $payload
     * @return void
     */
    public function process(string $payload): void
    {
        try {
            $data = $this->serializer->unserialize($payload);
            if (is_array($data) && !empty($data)) {
                $this->graphQlLogResource->insertLog($data);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Failed to process GraphQL log queue message: ' . $e->getMessage());
        }
    }
}
