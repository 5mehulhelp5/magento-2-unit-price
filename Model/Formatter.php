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

use Magento\Framework\Escaper;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Mageplaza\UnitPrice\Model\Data\UnitPriceResult;
use Psr\Log\LoggerInterface;

class Formatter
{
    /**
     * @param PriceCurrencyInterface $priceCurrency
     * @param Unit $unit
     * @param Escaper $escaper
     * @param LoggerInterface $logger
     */
    public function __construct(
        private PriceCurrencyInterface $priceCurrency,
        private Unit $unit,
        private Escaper $escaper,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param UnitPriceResult $result
     * @param int|null $storeId
     * @return string
     */
    public function format($result, $storeId = null)
    {
        try {
            return $this->buildText($result, $storeId);
        } catch (\Throwable $e) {
            $this->logger->debug('Unit price format failed: ' . $e->getMessage());

            return '';
        }
    }

    /**
     * @param UnitPriceResult $result
     * @param int|null $storeId
     * @return string
     */
    private function buildText($result, $storeId)
    {
        $price = $this->formatAmount($result->getValue(), $result->getCurrencyCode(), $storeId);
        $qty = $this->formatQty($result->getRefQty());
        $label = $this->unit->getLabel($result->getRefUnit());
        $excl = $result->getValueExclTax();
        if ($result->getTaxMode() === UnitPriceResult::TAX_BOTH && $excl !== null) {
            return (string) __(
                '%1 / %2 %3 (Excl. Tax: %4)',
                $price,
                $qty,
                $label,
                $this->formatAmount($excl, $result->getCurrencyCode(), $storeId)
            );
        }

        return (string) __('%1 / %2 %3', $price, $qty, $label);
    }

    /**
     * @param UnitPriceResult|null $result
     * @param int $productId
     * @param bool $placeholder
     * @return string
     */
    public function toHtml($result, $productId, $placeholder = false)
    {
        try {
            if ($result === null && !$placeholder) {
                return '';
            }
            $text = $result === null ? '' : $this->format($result);

            return '<div class="mp-unit-price" data-role="mp-unit-price" data-product-id="'
                . (int) $productId . '">' . $this->escaper->escapeHtml($text) . '</div>';
        } catch (\Throwable $e) {
            $this->logger->debug('Unit price toHtml failed: ' . $e->getMessage());

            return '';
        }
    }

    /**
     * @param string|null $json
     * @param int|null $storeId
     * @return string
     */
    public function formatSnapshot($json, $storeId)
    {
        try {
            if (!is_string($json) || $json === '') {
                return '';
            }
            $data = json_decode($json);
            if (!$data instanceof \stdClass) {
                return '';
            }
            $result = UnitPriceResult::fromSnapshot($data);

            return $result === null ? '' : $this->format($result, $storeId);
        } catch (\Throwable $e) {
            $this->logger->debug('Unit price snapshot format failed: ' . $e->getMessage());

            return '';
        }
    }

    /**
     * @param float $value
     * @param string $currencyCode
     * @param int|null $storeId
     * @return string
     */
    private function formatAmount($value, $currencyCode, $storeId)
    {
        return (string) $this->priceCurrency->format($value, false, 2, $storeId, $currencyCode);
    }

    /**
     * @param float $qty
     * @return string
     */
    private function formatQty($qty)
    {
        return rtrim(rtrim(number_format($qty, 4, '.', ''), '0'), '.');
    }
}
