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

class Unit
{
    public const OPTIONS = [
        1 => 'g',
        2 => 'kg',
        3 => 'ml',
        4 => 'l',
        5 => 'm',
        6 => 'm2',
        7 => 'piece',
    ];

    public const UNITS = [
        'g'     => ['weight', 0.001],
        'kg'    => ['weight', 1.0],
        'ml'    => ['volume', 0.001],
        'l'     => ['volume', 1.0],
        'm'     => ['length', 1.0],
        'm2'    => ['area', 1.0],
        'piece' => ['piece', 1.0],
    ];

    /**
     * @param string $code
     * @return string|null
     */
    public function getGroup($code)
    {
        return self::UNITS[(string) $code][0] ?? null;
    }

    /**
     * @param string $code
     * @return float|null
     */
    public function getFactor($code)
    {
        return isset(self::UNITS[(string) $code]) ? (float) self::UNITS[(string) $code][1] : null;
    }

    /**
     * @param float $qty
     * @param string $fromCode
     * @param string $toCode
     * @return float|null
     */
    public function convert($qty, $fromCode, $toCode)
    {
        $from = $this->getFactor($fromCode);
        $to = $this->getFactor($toCode);
        if ($from === null || $to === null || $to <= 0.0
            || $this->getGroup($fromCode) !== $this->getGroup($toCode)
        ) {
            return null;
        }

        return (float) $qty * $from / $to;
    }

    /**
     * @param int|string $optionId
     * @return string|null
     */
    public function getCodeByOptionId($optionId)
    {
        return self::OPTIONS[(int) $optionId] ?? null;
    }

    /**
     * @param string $code
     * @return string
     */
    public function getLabel($code): string
    {
        return $code === 'm2' ? (string) __('m²') : (string) __($code);
    }

    /**
     * @param string $group
     * @return string|null
     */
    public function getSmallestCode($group)
    {
        $found = null;
        $min = null;
        foreach (self::UNITS as $code => $def) {
            if ($def[0] === $group && ($min === null || $def[1] < $min)) {
                $min = $def[1];
                $found = $code;
            }
        }

        return $found;
    }
}
