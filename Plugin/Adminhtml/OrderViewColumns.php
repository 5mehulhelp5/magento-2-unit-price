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

use Magento\Framework\View\Element\AbstractBlock;
use Mageplaza\UnitPrice\Helper\Data;
use Psr\Log\LoggerInterface;

class OrderViewColumns
{
    public const COLUMN = 'mp_unit_price';

    /**
     * @param Data $helper
     * @param LoggerInterface $logger
     */
    public function __construct(
        private Data $helper,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param AbstractBlock $subject
     * @param array $result
     * @return array
     */
    public function afterGetColumns($subject, $result)
    {
        try {
            if (!is_array($result) || !isset($result[self::COLUMN])) {
                return $result;
            }
            $order = $subject->getOrder();
            if (!$order || !$this->helper->isEnabled($order->getStoreId())) {
                unset($result[self::COLUMN]);
            }

            return $result;
        } catch (\Throwable $e) {
            $this->logger->debug(
                'Mageplaza_UnitPrice Plugin OrderViewColumns::afterGetColumns: ' . $e->getMessage(),
                ['exception' => $e]
            );

            return $result;
        }
    }
}
