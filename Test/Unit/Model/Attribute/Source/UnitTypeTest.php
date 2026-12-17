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

namespace Mageplaza\UnitPrice\Test\Unit\Model\Attribute\Source;

use Mageplaza\UnitPrice\Model\Attribute\Source\UnitType;
use Mageplaza\UnitPrice\Model\Unit;
use PHPUnit\Framework\TestCase;

class UnitTypeTest extends TestCase
{
    public function testOptions()
    {
        $options = (new UnitType())->getAllOptions();

        $this->assertCount(8, $options);
        $this->assertSame('', $options[0]['value']);
        $this->assertSame(' ', $options[0]['label']);

        $labels = [];
        foreach (array_slice($options, 1) as $option) {
            $labels[$option['value']] = (string) $option['label'];
        }
        $this->assertSame(array_keys(Unit::OPTIONS), array_keys($labels));
        $this->assertSame(
            [1 => 'g', 2 => 'kg', 3 => 'ml', 4 => 'l', 5 => 'm', 6 => 'm²', 7 => 'piece'],
            $labels
        );
    }

    public function testOptionTextByValue()
    {
        $this->assertSame('kg', (string) (new UnitType())->getOptionText(2));
    }

    public function testWithoutEmptyOption()
    {
        $source = new UnitType();
        $options = $source->getAllOptions(false);
        $this->assertCount(7, $options);
        $this->assertSame(1, $options[0]['value']);
        $this->assertCount(8, $source->getAllOptions());
        $this->assertCount(7, $source->getAllOptions(false));
    }
}
