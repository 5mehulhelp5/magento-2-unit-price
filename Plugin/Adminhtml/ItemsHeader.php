<?php
/**
 * Mageplaza
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Mageplaza.com license that is
 * available through the world-wide-web at this URL:
 * https://www.mageplaza.com/LICENSE.txt
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to newer
 * version in the future.
 *
 * @category    Mageplaza
 * @package     Mageplaza_UnitPrice
 * @copyright   Copyright (c) Mageplaza (https://www.mageplaza.com/)
 * @license     https://www.mageplaza.com/LICENSE.txt
 */

namespace Mageplaza\UnitPrice\Plugin\Adminhtml;

use Magento\Framework\Escaper;
use Magento\Framework\View\Element\AbstractBlock;
use Mageplaza\UnitPrice\Helper\Data;
use Psr\Log\LoggerInterface;

class ItemsHeader
{
    public const PARENT_BLOCKS = [
        \Magento\Sales\Block\Adminhtml\Order\Invoice\View\Items::class,
        \Magento\Sales\Block\Adminhtml\Order\Invoice\Create\Items::class,
        \Magento\Sales\Block\Adminhtml\Order\Creditmemo\View\Items::class,
        \Magento\Sales\Block\Adminhtml\Order\Creditmemo\Create\Items::class,
    ];

    /**
     * @param Data $helper
     * @param Escaper $escaper
     * @param LoggerInterface $logger
     */
    public function __construct(
        private Data $helper,
        private Escaper $escaper,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param AbstractBlock $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml($subject, $result)
    {
        try {
            if (!is_string($result) || $result === '' || !$this->isEnabled($subject)) {
                return $result;
            }
            $label = $this->escaper->escapeHtml(__('Unit Price'));
            $header = '<th class="col-mp-unit-price"><span>' . $label . '</span></th>';
            $replaced = preg_replace(
                '~(</tr>)(\s*</thead>)~i',
                $header . '$1$2',
                $result,
                1,
                $count
            );

            return $count && $replaced !== null ? $replaced : $result;
        } catch (\Throwable $e) {
            $this->logger->debug(
                'Mageplaza_UnitPrice Plugin ItemsHeader::afterToHtml: ' . $e->getMessage(),
                ['exception' => $e]
            );

            return $result;
        }
    }

    /**
     * @param AbstractBlock $subject
     * @return bool
     */
    private function isEnabled($subject)
    {
        $order = is_callable([$subject, 'getOrder']) ? $subject->getOrder() : null;

        return $order && $this->helper->isEnabled($order->getStoreId());
    }
}
