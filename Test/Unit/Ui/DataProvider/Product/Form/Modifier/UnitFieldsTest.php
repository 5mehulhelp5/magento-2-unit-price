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

namespace Mageplaza\UnitPrice\Test\Unit\Ui\DataProvider\Product\Form\Modifier;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Locator\LocatorInterface;
use Mageplaza\UnitPrice\Ui\DataProvider\Product\Form\Modifier\UnitFields;
use PHPUnit\Framework\TestCase;

class UnitFieldsTest extends TestCase
{
    /**
     * @param int|null $productId
     *
     * @return UnitFields
     */
    private function modifier($productId)
    {
        $product = $this->createMock(ProductInterface::class);
        $product->method('getId')->willReturn($productId);
        $locator = $this->createMock(LocatorInterface::class);
        $locator->method('getProduct')->willReturn($product);

        return new UnitFields($locator);
    }

    public function testMissingValueBecomesYes(): void
    {
        $data = $this->modifier(7)->modifyData([7 => ['product' => ['sku' => 'A']]]);
        $this->assertSame('1', $data[7]['product']['mp_unit_enabled']);
    }

    public function testEmptyValueBecomesYes(): void
    {
        $data = $this->modifier(7)->modifyData([7 => ['product' => ['mp_unit_enabled' => '']]]);
        $this->assertSame('1', $data[7]['product']['mp_unit_enabled']);
    }

    public function testStoredNoIsKept(): void
    {
        $data = $this->modifier(7)->modifyData([7 => ['product' => ['mp_unit_enabled' => '0']]]);
        $this->assertSame('0', $data[7]['product']['mp_unit_enabled']);
    }

    public function testNewProductUntouched(): void
    {
        $in = [null => ['product' => []]];
        $this->assertSame($in, $this->modifier(null)->modifyData($in));
    }

    public function testNetContentWithoutTrailingZeros(): void
    {
        $data = $this->modifier(7)->modifyData([7 => ['product' => ['mp_unit_qty' => '500.000000']]]);
        $this->assertSame('500', $data[7]['product']['mp_unit_qty']);
        $data = $this->modifier(7)->modifyData([7 => ['product' => ['mp_unit_qty' => '0.250000']]]);
        $this->assertSame('0.25', $data[7]['product']['mp_unit_qty']);
    }

    public function testMetaUntouched(): void
    {
        $this->assertSame(['a' => 1], $this->modifier(7)->modifyMeta(['a' => 1]));
    }
}
