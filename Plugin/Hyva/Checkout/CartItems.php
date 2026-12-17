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

namespace Mageplaza\UnitPrice\Plugin\Hyva\Checkout;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Escaper;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\Formatter;
use Psr\Log\LoggerInterface;

class CartItems
{
    /**
     * @param CheckoutSession $checkoutSession
     * @param Calculator $calculator
     * @param Formatter $formatter
     * @param Escaper $escaper
     * @param LoggerInterface $logger
     */
    public function __construct(
        private CheckoutSession $checkoutSession,
        private Calculator $calculator,
        private Formatter $formatter,
        private Escaper $escaper,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param mixed $subject
     * @param array|null $result
     * @return array|null
     */
    public function afterGetQuoteItemData($subject, $result)
    {
        if (!is_array($result) || !$result) {
            return $result;
        }
        try {
            $quote = $this->checkoutSession->getQuote();
        } catch (\Throwable $e) {
            $this->logger->debug('Unit price Hyva checkout: ' . $e->getMessage());

            return $result;
        }
        foreach ($result as $index => $itemData) {
            try {
                $result[$index] = $this->addUnitPrice($quote, $itemData);
            } catch (\Throwable $e) {
                $this->logger->debug('Unit price Hyva checkout item: ' . $e->getMessage());
            }
        }

        return $result;
    }

    /**
     * @param \Magento\Quote\Model\Quote $quote
     * @param mixed $itemData
     * @return mixed
     */
    private function addUnitPrice($quote, $itemData)
    {
        if (!is_array($itemData) || empty($itemData['item_id'])) {
            return $itemData;
        }
        $quoteItem = $quote->getItemById($itemData['item_id']);
        if (!$quoteItem) {
            return $itemData;
        }
        $unitPrice = $this->calculator->calculateForQuoteItem($quoteItem);
        if ($unitPrice === null) {
            return $itemData;
        }
        $text = $this->formatter->format($unitPrice, (int) $quote->getStoreId());
        if ($text === '') {
            return $itemData;
        }
        if (empty($itemData['options']) || !is_array($itemData['options'])) {
            $itemData['options'] = [];
        }
        $itemData['options'][] = [
            'label' => __('Unit price'),
            'value' => $this->escaper->escapeHtml($text)
        ];

        return $itemData;
    }
}
