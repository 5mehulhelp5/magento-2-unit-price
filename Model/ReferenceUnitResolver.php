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

use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Model\Config\Source\ReferenceUnit;

class ReferenceUnitResolver
{
    private const DEFAULTS = [
        Data::GROUP_WEIGHT => [1.0, 'kg'],
        Data::GROUP_VOLUME => [1.0, 'l'],
        Data::GROUP_LENGTH => [1.0, 'm'],
        Data::GROUP_AREA   => [1.0, 'm2'],
        Data::GROUP_PIECE  => [1.0, 'piece'],
    ];

    /**
     * @var array
     */
    private $memo = [];

    /**
     * @param Data $helper
     * @param Unit $unit
     */
    public function __construct(
        private Data $helper,
        private Unit $unit
    ) {
    }

    /**
     * @param string $group
     * @param int|null $storeId
     * @return array
     */
    public function resolve($group, $storeId)
    {
        $key = $group . '|' . (int) $storeId;
        if (!isset($this->memo[$key])) {
            $this->memo[$key] = $this->parse($group, $this->helper->getReferenceOverride($group, $storeId));
        }

        return $this->memo[$key];
    }

    /**
     * @param string $group
     * @param string $raw
     * @return array
     */
    private function parse($group, $raw)
    {
        $default = self::DEFAULTS[$group] ?? [1.0, $group];
        $result = ['qty' => $default[0], 'code' => $default[1]];
        if (!isset(ReferenceUnit::VALUES[$group][trim((string) $raw)])) {
            return $result;
        }
        $parts = explode('|', trim((string) $raw));
        if (count($parts) !== 2) {
            return $result;
        }
        $qty = trim($parts[0]);
        $code = trim($parts[1]);
        if (is_numeric($qty) && (float) $qty > 0 && $this->unit->getGroup($code) === $group) {
            $result = ['qty' => (float) $qty, 'code' => $code];
        }

        return $result;
    }
}
