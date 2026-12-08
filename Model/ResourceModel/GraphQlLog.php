<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class GraphQlLog extends AbstractDb
{
    private const array ALLOWED_COLUMNS = [
        'trace_id',
        'client_ip',
        'top_level_operation_name',
        'operation_names',
        'store_code',
        'http_method',
        'http_status',
        'duration_ms',
        'request_url',
        'request_headers',
        'request_body',
        'request_variables',
        'response_headers',
        'response_body',
    ];

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init('av_graphql_log', 'entity_id');
    }

    /**
     * Insert a single log record directly
     *
     * @param array $data
     * @return void
     */
    public function insertLog(array $data): void
    {
        $row = array_intersect_key($data, array_flip(self::ALLOWED_COLUMNS));
        if (empty($row)) {
            return;
        }
        $this->getConnection()->insert($this->getMainTable(), $row);
    }

    /**
     * Delete logs older than given days in batches to avoid table locks
     *
     * @param int $days
     * @param int $batchSize
     * @return int
     */
    public function deleteOlderThanBatch(int $days, int $batchSize = 1000): int
    {
        if ($days <= 0) {
            return 0;
        }

        $connection = $this->getConnection();
        $table = $this->getMainTable();
        $totalDeleted = 0;

        do {
            $sql = sprintf(
                'DELETE FROM %s WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY) LIMIT %d',
                $connection->quoteIdentifier($table),
                $days,
                $batchSize
            );
            $affected = $connection->query($sql)->rowCount();
            $totalDeleted += $affected;
        } while ($affected >= $batchSize);

        return $totalDeleted;
    }

    /**
     * Truncate all log records
     *
     * @return void
     */
    public function truncateLogs(): void
    {
        $this->getConnection()->truncateTable($this->getMainTable());
    }
}
