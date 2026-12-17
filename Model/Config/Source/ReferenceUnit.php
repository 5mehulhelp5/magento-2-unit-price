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

namespace Mageplaza\UnitPrice\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ReferenceUnit implements OptionSourceInterface
{
    public const VALUES = [
        'weight' => ['1|kg' => '1 kg', '100|g' => '100 g'],
        'volume' => ['1|l' => '1 l', '100|ml' => '100 ml'],
        'length' => ['1|m' => '1 m'],
        'area'   => ['1|m2' => '1 m²'],
        'piece'  => ['1|piece' => '1 piece'],
    ];

    /**
     * @var string
     */
    private $group;

    /**
     * @param string $group
     */
    public function __construct($group = 'weight')
    {
        $this->group = (string) $group;
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        $options = [];
        foreach ($this->getValues() as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * @return array
     */
    private function getValues()
    {
        $values = [];
        foreach (self::VALUES[$this->group] ?? [] as $value => $label) {
            // phpcs:ignore Magento2.Translation.ConstantUsage
            $values[$value] = __($label);
        }

        return $values;
    }
}
