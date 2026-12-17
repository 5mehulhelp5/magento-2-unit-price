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

namespace Mageplaza\UnitPrice\ViewModel;

use Magento\Framework\Escaper;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Model\Formatter;
use Mageplaza\UnitPrice\Model\OrderSnapshot;
use Psr\Log\LoggerInterface;

class UnitPrice implements ArgumentInterface
{
    /**
     * @param OrderSnapshot $orderSnapshot
     * @param Formatter $formatter
     * @param Escaper $escaper
     * @param LoggerInterface $logger
     * @param Data $helper
     */
    public function __construct(
        private OrderSnapshot $orderSnapshot,
        private Formatter $formatter,
        private Escaper $escaper,
        private LoggerInterface $logger,
        private Data $helper
    ) {
    }

    /**
     * @param object|null $item Order, invoice or credit memo item
     * @return string
     */
    public function getOrderItemHtml($item)
    {
        try {
            if (!$item) {
                return '';
            }
            if (!$this->isOrderItem($item) && is_callable([$item, 'getOrderItem'])) {
                $item = $item->getOrderItem();
            }
            if (!$item) {
                return '';
            }
            $object = $this->orderSnapshot->readObject($item);
            if ($object === null) {
                return '';
            }
            $order = $item->getOrder();
            $storeId = $order ? $order->getStoreId() : $item->getStoreId();
            if (!$this->helper->isEnabled($storeId)) {
                return '';
            }
            $text = $this->formatter->formatSnapshot((string) json_encode($object), $storeId);
            if ($text === '') {
                return '';
            }

            return '<span class="mp-unit-price">' . $this->escaper->escapeHtml($text) . '</span>';
        } catch (\Throwable $e) {
            $this->logger->debug('Unit price order item html failed: ' . $e->getMessage());

            return '';
        }
    }

    /**
     * @param object $item
     * @return bool
     */
    private function isOrderItem($item)
    {
        return $item instanceof \Magento\Sales\Model\Order\Item;
    }
}
