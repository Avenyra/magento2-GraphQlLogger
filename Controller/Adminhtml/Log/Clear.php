<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Controller\Adminhtml\Log;

use Avenyra\GraphQlLogger\Model\ResourceModel\GraphQlLog as GraphQlLogResource;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpGetActionInterface;

class Clear extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Avenyra_GraphQlLogger::logs';

    /**
     * @param Context $context
     * @param GraphQlLogResource $graphQlLogResource
     */
    public function __construct(
        Context $context,
        private readonly GraphQlLogResource $graphQlLogResource
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        try {
            $this->graphQlLogResource->truncateLogs();
            $this->messageManager->addSuccessMessage(__('All GraphQL logs have been cleared.'));
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Unable to clear logs: %1', $e->getMessage()));
        }

        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        return $resultRedirect->setPath('*/*/index');
    }
}
