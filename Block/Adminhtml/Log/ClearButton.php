<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Block\Adminhtml\Log;

use Magento\Backend\Block\Widget\Context;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class ClearButton implements ButtonProviderInterface
{
    /**
     * @param Context $context
     */
    public function __construct(
        private readonly Context $context
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getButtonData(): array
    {
        $url = $this->context->getUrlBuilder()->getUrl('av_graphqllogger/log/clear');
        $message = __('Are you sure you want to clear all GraphQL logs?');

        return [
            'label' => __('Clear All Logs'),
            'class' => 'primary',
            'on_click' => sprintf("deleteConfirm('%s', '%s')", $message, $url),
            'sort_order' => 10,
        ];
    }
}
