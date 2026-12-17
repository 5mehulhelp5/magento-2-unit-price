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

namespace Mageplaza\UnitPrice\Model\Data;

use Mageplaza\UnitPrice\Model\Unit;

class UnitPriceResult
{
    public const TAX_INCL = 'incl';
    public const TAX_EXCL = 'excl';
    public const TAX_BOTH = 'both';

    /**
     * @param float $value
     * @param float|null $valueExclTax
     * @param string $taxMode
     * @param float $refQty
     * @param string $refUnit
     * @param string $currencyCode
     */
    public function __construct(
        private float $value,
        private ?float $valueExclTax,
        private string $taxMode,
        private float $refQty,
        private string $refUnit,
        private string $currencyCode
    ) {
    }

    /**
     * @return float
     */
    public function getValue(): float
    {
        return $this->value;
    }

    /**
     * @return float|null
     */
    public function getValueExclTax(): ?float
    {
        return $this->valueExclTax;
    }

    /**
     * @return string
     */
    public function getTaxMode(): string
    {
        return $this->taxMode;
    }

    /**
     * @return float
     */
    public function getRefQty(): float
    {
        return $this->refQty;
    }

    /**
     * @return string
     */
    public function getRefUnit(): string
    {
        return $this->refUnit;
    }

    /**
     * @return string
     */
    public function getCurrencyCode(): string
    {
        return $this->currencyCode;
    }

    /**
     * @return array
     */
    public function toSnapshot(): array
    {
        return [
            'v' => number_format($this->value, 2, '.', ''),
            'x' => $this->valueExclTax === null ? null : number_format($this->valueExclTax, 2, '.', ''),
            't' => $this->taxMode,
            'q' => rtrim(rtrim(number_format($this->refQty, 4, '.', ''), '0'), '.'),
            'u' => $this->refUnit,
            'c' => $this->currencyCode,
        ];
    }

    /**
     * @param mixed $data
     *
     * @return self|null
     */
    public static function fromSnapshot($data): ?self
    {
        if ($data instanceof \stdClass) {
            $data = (array) $data;
        }
        if (!is_array($data)) {
            return null;
        }
        foreach (['v', 'q'] as $k) {
            if (!isset($data[$k]) || !is_numeric($data[$k])) {
                return null;
            }
        }
        foreach (['t', 'u', 'c'] as $k) {
            if (!isset($data[$k]) || !is_string($data[$k]) || $data[$k] === '') {
                return null;
            }
        }
        if (!in_array($data['t'], [self::TAX_INCL, self::TAX_EXCL, self::TAX_BOTH], true)) {
            return null;
        }
        if (!array_key_exists($data['u'], Unit::UNITS) || !preg_match('/^[A-Z]{3}$/', $data['c'])) {
            return null;
        }
        $excl = isset($data['x']) && is_numeric($data['x']) ? (float) $data['x'] : null;

        return new self((float) $data['v'], $excl, $data['t'], (float) $data['q'], $data['u'], $data['c']);
    }
}
