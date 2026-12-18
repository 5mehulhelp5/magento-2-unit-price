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

namespace Mageplaza\UnitPrice\Plugin\Catalog\Pricing\Render;

use Magento\Catalog\Pricing\Render\FinalPriceBox as Subject;
use Magento\Framework\Pricing\Render;
use Magento\Store\Model\StoreManagerInterface;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\Formatter;
use Psr\Log\LoggerInterface;

class FinalPriceBox
{
    private const PRICE_CODE = 'final_price';
    private const FLAG = 'mp_unit_price_done';
    private const CLONE_SUFFIX = '_clone';
    private const TYPE_CONFIGURABLE = 'configurable';
    private const TYPE_BUNDLE = 'bundle';

    /**
     * @param Calculator $calculator
     * @param Formatter $formatter
     * @param Data $helper
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        private Calculator $calculator,
        private Formatter $formatter,
        private Data $helper,
        private StoreManagerInterface $storeManager,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param Subject $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml(Subject $subject, $result)
    {
        try {
            if (!is_string($result) || trim($result) === '') {
                return $result;
            }
            if ($subject->getPrice()->getPriceCode() !== self::PRICE_CODE
                || $subject->getData(self::FLAG)
                || $subject->getData('price_id_suffix') === self::CLONE_SUFFIX
            ) {
                return $result;
            }
            $html = $this->buildHtml($subject);
            if ($html === '') {
                return $result;
            }
            $subject->setData(self::FLAG, true);

            return $result . $html;
        } catch (\Throwable $e) {
            $this->logger->debug(
                'Mageplaza_UnitPrice FinalPriceBox::afterToHtml: ' . $e->getMessage(),
                ['exception' => $e]
            );

            return $result;
        }
    }

    /**
     * @param Subject $subject
     * @return string
     */
    private function buildHtml($subject)
    {
        $product = $subject->getSaleableItem();
        $storeId = (int) $this->storeManager->getStore()->getId();
        if (!$this->helper->isEnabled($storeId)) {
            return '';
        }
        $type = $product->getTypeId();
        $isView = $subject->getData('zone') === Render::ZONE_ITEM_VIEW;
        $isBundle = $type === self::TYPE_BUNDLE;
        if ($isBundle && !$isView) {
            return '';
        }
        $placeholder = $type === self::TYPE_CONFIGURABLE || ($isBundle && $isView);
        $unitPrice = $this->calculator->calculateForProduct($product, $storeId, $isBundle);

        return $this->formatter->toHtml($unitPrice, (int) $product->getId(), $placeholder);
    }
}
