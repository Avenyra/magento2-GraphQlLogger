<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Block\Adminhtml\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;

class AllowedAuthTokens extends AbstractFieldArray
{
    /**
     * @inheritdoc
     */
    protected function _prepareToRender(): void
    {
        $this->addColumn(
            'token',
            [
                'label' => __('Bearer Token'),
                'class' => 'required-entry',
            ]
        );
        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add Token');
    }
}
