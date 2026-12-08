<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Model;

use Avenyra\GraphQlLogger\Model\ResourceModel\GraphQlLog as GraphQlLogResource;
use Magento\Framework\Model\AbstractModel;

class GraphQlLog extends AbstractModel
{
    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(GraphQlLogResource::class);
    }
}
