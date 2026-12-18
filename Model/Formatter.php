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

class Formatter
{
    public const CSS_CLASS = 'mp-unit-price text-sm text-gray-600';

    /**
     * @param PriceCurrencyInterface $priceCurrency
     * @param Unit $unit
     * @param Escaper $escaper
     */
    public function __construct(
        private PriceCurrencyInterface $priceCurrency,
        private Unit $unit,
        private Escaper $escaper
    ) {
    }

    /**
     * @param UnitPriceResult $result
     * @param int|null $storeId
     * @return string
     */
    public function format($result, $storeId = null)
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
        if ($result === null && !$placeholder) {
            return '';
        }
        $text = $result === null ? '' : $this->format($result);

        return '<div class="' . self::CSS_CLASS . '" data-role="mp-unit-price" data-product-id="'
            . (int) $productId . '">' . $this->escaper->escapeHtml($text) . '</div>';
    }

    /**
     * @param UnitPriceResult|null $result
     * @param int $productId
     * @return string
     */
    public function toInlineHtml($result, $productId)
    {
        if ($result === null) {
            return '';
        }

        return '<span class="' . self::CSS_CLASS . '" style="display:block" data-role="mp-unit-price" data-product-id="'
            . (int) $productId . '">' . $this->escaper->escapeHtml($this->format($result)) . '</span>';
    }

    /**
     * @param string|null $json
     * @param int|null $storeId
     * @return string
     */
    public function formatSnapshot($json, $storeId)
    {
        if (!is_string($json) || $json === '') {
            return '';
        }
        $data = json_decode($json);
        if (!$data instanceof \stdClass) {
            return '';
        }
        $result = UnitPriceResult::fromSnapshot($data);

        return $result === null ? '' : $this->format($result, $storeId);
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
