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

namespace Mageplaza\UnitPrice\Plugin\Quote\Model\Cart;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\TotalsInterface;
use Magento\Quote\Api\Data\TotalsItemExtensionFactory;
use Magento\Quote\Model\Cart\CartTotalRepository as TotalRepository;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\Formatter;
use Psr\Log\LoggerInterface;

class CartTotalRepository
{
    /**
     * @param CartRepositoryInterface $quoteRepository
     * @param Calculator $calculator
     * @param Formatter $formatter
     * @param TotalsItemExtensionFactory $extensionFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private CartRepositoryInterface $quoteRepository,
        private Calculator $calculator,
        private Formatter $formatter,
        private TotalsItemExtensionFactory $extensionFactory,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param TotalRepository $subject
     * @param TotalsInterface $result
     * @param int|string $cartId
     * @return TotalsInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(TotalRepository $subject, $result, $cartId)
    {
        try {
            $items = $result->getItems();
            if (!$items) {
                return $result;
            }
            $quote = $this->quoteRepository->getActive($cartId);
            foreach ($items as $totalsItem) {
                $this->applyToItem($totalsItem, $quote);
            }
        } catch (\Throwable $e) {
            $this->logger->debug('Unit price cart totals failed: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * @param \Magento\Quote\Api\Data\TotalsItemInterface $totalsItem
     * @param \Magento\Quote\Model\Quote $quote
     * @return void
     */
    private function applyToItem($totalsItem, $quote)
    {
        try {
            $text = '';
            $quoteItem = $quote->getItemById($totalsItem->getItemId());
            if ($quoteItem) {
                $unitPrice = $this->calculator->calculateForQuoteItem($quoteItem);
                $text = $unitPrice === null ? '' : $this->formatter->format($unitPrice);
            }
            $extension = $totalsItem->getExtensionAttributes() ?: $this->extensionFactory->create();
            $extension->setMpUnitPrice($text);
            $totalsItem->setExtensionAttributes($extension);
        } catch (\Throwable $e) {
            $this->logger->debug('Unit price totals item failed: ' . $e->getMessage());
        }
    }
}
