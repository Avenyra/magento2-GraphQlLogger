<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class LogStorage implements OptionSourceInterface
{
    public const string STORAGE_FILE = 'file';
    public const string STORAGE_DATABASE = 'database';
    public const string STORAGE_BOTH = 'both';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::STORAGE_FILE, 'label' => __('File System')],
            ['value' => self::STORAGE_DATABASE, 'label' => __('Database')],
            ['value' => self::STORAGE_BOTH, 'label' => __('Both (File & Database)')],
        ];
    }
}
