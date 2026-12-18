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

namespace Mageplaza\UnitPrice\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Mageplaza\UnitPrice\Model\OrderSnapshot;
use Psr\Log\LoggerInterface;

class CaptureSnapshot implements ObserverInterface
{
    /**
     * @param OrderSnapshot $orderSnapshot
     * @param LoggerInterface $logger
     */
    public function __construct(
        private OrderSnapshot $orderSnapshot,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        try {
            $order = $observer->getEvent()->getData('order');
            $quote = $observer->getEvent()->getData('quote');
            if ($order && $quote) {
                $this->orderSnapshot->capture($quote, $order);
            }
        } catch (\Throwable $e) {
            $this->logger->debug(
                'Mageplaza_UnitPrice CaptureSnapshot::execute: ' . $e->getMessage(),
                ['exception' => $e]
            );
        }
    }
}
