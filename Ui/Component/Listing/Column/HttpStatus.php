<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Ui\Component\Listing\Column;

use Magento\Ui\Component\Listing\Columns\Column;

class HttpStatus extends Column
{
    /**
     * @inheritdoc
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                if (isset($item['http_status']) && $item['http_status'] !== '') {
                    $status = (int)$item['http_status'];
                    $isError = $status >= 400;
                    $color = $isError ? '#b91c1c' : '#15803d';
                    $bg = $isError ? '#fef2f2' : '#f0fdf4';
                    $item[$this->getData('name')] = sprintf(
                        '<span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:12px;font-weight:600;color:%s;background:%s;">%d</span>',
                        $color,
                        $bg,
                        $status
                    );
                }
            }
        }

        return $dataSource;
    }
}
