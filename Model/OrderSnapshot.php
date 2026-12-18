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

namespace Mageplaza\UnitPrice\Model;

use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use Mageplaza\UnitPrice\Model\Data\UnitPriceResult;

class OrderSnapshot
{
    public const KEY = 'mp_unit_price';

    /**
     * @param Calculator $calculator
     */
    public function __construct(
        private Calculator $calculator
    ) {
    }

    /**
     * @param Quote $quote
     * @param Order $order
     * @return void
     */
    public function capture($quote, $order)
    {
        $quoteItems = [];
        foreach ($quote->getAllItems() as $quoteItem) {
            $quoteItems[(int) $quoteItem->getId()] = $quoteItem;
        }
        foreach ($order->getAllItems() as $orderItem) {
            $this->captureItem($orderItem, $quoteItems);
        }
    }

    /**
     * @param \Magento\Sales\Model\Order\Item $orderItem
     * @param array $quoteItems
     * @return void
     */
    private function captureItem($orderItem, array $quoteItems)
    {
        if ($orderItem->getParentItem()) {
            return;
        }
        $quoteItem = $quoteItems[(int) $orderItem->getQuoteItemId()] ?? null;
        if ($quoteItem === null) {
            return;
        }
        $raw = $orderItem->getAdditionalData();
        if ($raw === null || $raw === '') {
            $data = new \stdClass();
        } else {
            $data = json_decode((string) $raw);
            if (!$data instanceof \stdClass) {
                return;
            }
        }
        $result = $this->calculator->calculateForQuoteItem($quoteItem);
        if ($result === null) {
            return;
        }
        $data->{self::KEY} = (object) $result->toSnapshot();
        $json = json_encode($data);
        if ($json === false) {
            return;
        }
        $orderItem->setAdditionalData($json);
    }

    /**
     * @param \Magento\Sales\Model\Order\Item $item
     * @return UnitPriceResult|null
     */
    public function read($item)
    {
        $object = $this->readObject($item);

        return $object === null ? null : UnitPriceResult::fromSnapshot($object);
    }

    /**
     * @param \Magento\Sales\Model\Order\Item $item
     * @return \stdClass|null
     */
    public function readObject($item)
    {
        $raw = $item->getAdditionalData();
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $data = json_decode($raw);
        if (!$data instanceof \stdClass || !isset($data->{self::KEY}) || !$data->{self::KEY} instanceof \stdClass) {
            return null;
        }

        return $data->{self::KEY};
    }
}
