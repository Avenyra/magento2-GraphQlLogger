<?php

/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Helper;

use Avenyra\GraphQlLogger\Model\Config\Source\LogStorage;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const string XML_PATH_LOGGER_ENABLED = 'av_graphql_logger/general/enabled';
    private const string XML_PATH_CACHED_REQUEST_LOGGER_ENABLED = 'av_graphql_logger/general/cached_request_logger';
    private const string XML_PATH_LOG_STORAGE = 'av_graphql_logger/general/log_storage';
    private const string XML_PATH_TRACK_ALL_OPERATIONS = 'av_graphql_logger/general/track_all_operations';
    private const string XML_PATH_OPERATIONS_TO_WATCH = 'av_graphql_logger/general/operations_to_watch';
    private const string XML_PATH_ASYNC_ENABLED = 'av_graphql_logger/general/async_enabled';
    private const string XML_PATH_MAX_PAYLOAD_BYTES = 'av_graphql_logger/general/max_payload_bytes';
    private const string XML_PATH_SAMPLING_RATE = 'av_graphql_logger/general/sampling_rate';
    private const string XML_PATH_ALWAYS_LOG_ERRORS = 'av_graphql_logger/general/always_log_errors';
    private const string XML_PATH_LOG_RETENTION_DAYS = 'av_graphql_logger/general/log_retention_days';
    private const string XML_PATH_IP_FILTERING_ENABLED = 'av_graphql_logger/general/ip_filtering_enabled';
    private const string XML_PATH_ALLOWED_IPS = 'av_graphql_logger/general/allowed_ips';
    private const string XML_PATH_AUTH_FILTERING_ENABLED = 'av_graphql_logger/general/auth_filtering_enabled';
    private const string XML_PATH_ALLOWED_AUTH_TOKENS = 'av_graphql_logger/general/allowed_auth_tokens';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param SerializerInterface $serializer
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * Get store configuration value
     *
     * @param string $path
     * @param string $scope
     * @param int|null $storeId
     * @return mixed
     */
    public function getConfigValue(string $path, string $scope, ?int $storeId = null): mixed
    {
        return $this->scopeConfig->getValue($path, $scope, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isLoggerEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(
            self::XML_PATH_LOGGER_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isCachedRequestLoggerEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(
            self::XML_PATH_CACHED_REQUEST_LOGGER_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getLogStorage(?int $storeId = null): string
    {
        return (string)($this->getConfigValue(
            self::XML_PATH_LOG_STORAGE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ) ?: LogStorage::STORAGE_FILE);
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isTrackAllOperations(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(
            self::XML_PATH_TRACK_ALL_OPERATIONS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param int|null $storeId
     * @return string[]
     */
    public function getOperationsToWatch(?int $storeId = null): array
    {
        $raw = $this->getConfigValue(
            self::XML_PATH_OPERATIONS_TO_WATCH,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        if (empty($raw)) {
            return [];
        }

        try {
            $rows = is_string($raw) ? $this->serializer->unserialize($raw) : (array)$raw;
        } catch (\InvalidArgumentException) {
            return [];
        }

        if (!is_array($rows)) {
            return [];
        }

        $operations = [];
        foreach ($rows as $row) {
            if (!empty($row['operation_name'])) {
                $operations[] = trim((string)$row['operation_name']);
            }
        }

        return array_values(array_unique($operations));
    }

    /**
     * @return bool
     */
    public function isAsyncEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ASYNC_ENABLED);
    }

    /**
     * @return int
     */
    public function getMaxPayloadBytes(): int
    {
        $value = (int)$this->scopeConfig->getValue(self::XML_PATH_MAX_PAYLOAD_BYTES);
        return $value > 0 ? $value : 65536;
    }

    /**
     * @param int|null $storeId
     * @return int
     */
    public function getSamplingRate(?int $storeId = null): int
    {
        $rate = (int)$this->getConfigValue(
            self::XML_PATH_SAMPLING_RATE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        return max(1, min(100, $rate ?: 100));
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isAlwaysLogErrors(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(
            self::XML_PATH_ALWAYS_LOG_ERRORS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @return int
     */
    public function getLogRetentionDays(): int
    {
        return max(0, (int)$this->scopeConfig->getValue(self::XML_PATH_LOG_RETENTION_DAYS));
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isIpFilteringEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(
            self::XML_PATH_IP_FILTERING_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param int|null $storeId
     * @return string[]
     */
    public function getAllowedIps(?int $storeId = null): array
    {
        $raw = $this->getConfigValue(
            self::XML_PATH_ALLOWED_IPS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        if (empty($raw)) {
            return [];
        }

        try {
            $rows = is_string($raw) ? $this->serializer->unserialize($raw) : (array)$raw;
        } catch (\InvalidArgumentException) {
            return [];
        }

        if (!is_array($rows)) {
            return [];
        }

        $ips = [];
        foreach ($rows as $row) {
            if (!empty($row['ip_address'])) {
                $ips[] = trim((string)$row['ip_address']);
            }
        }

        return array_values(array_unique($ips));
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isAuthFilteringEnabled(?int $storeId = null): bool
    {
        return (bool)$this->getConfigValue(
            self::XML_PATH_AUTH_FILTERING_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param int|null $storeId
     * @return string[]
     */
    public function getAllowedAuthTokens(?int $storeId = null): array
    {
        $raw = $this->getConfigValue(
            self::XML_PATH_ALLOWED_AUTH_TOKENS,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        if (empty($raw)) {
            return [];
        }

        try {
            $rows = is_string($raw) ? $this->serializer->unserialize($raw) : (array)$raw;
        } catch (\InvalidArgumentException) {
            return [];
        }

        if (!is_array($rows)) {
            return [];
        }

        $tokens = [];
        foreach ($rows as $row) {
            if (!empty($row['token'])) {
                $tokens[] = trim((string)$row['token']);
            }
        }

        return array_values(array_unique($tokens));
    }
}
