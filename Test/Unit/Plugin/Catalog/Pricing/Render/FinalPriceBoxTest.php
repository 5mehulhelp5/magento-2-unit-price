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

namespace Mageplaza\UnitPrice\Test\Unit\Plugin\Catalog\Pricing\Render;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Render\FinalPriceBox as Subject;
use Magento\Framework\Pricing\Price\PriceInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\Data\UnitPriceResult;
use Mageplaza\UnitPrice\Model\Formatter;
use Mageplaza\UnitPrice\Plugin\Catalog\Pricing\Render\FinalPriceBox;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class FinalPriceBoxTest extends TestCase
{
    /**
     * @var Calculator|MockObject
     */
    private $calculator;

    /**
     * @var Formatter|MockObject
     */
    private $formatter;

    /**
     * @var Data|MockObject
     */
    private $helper;

    /**
     * @var FinalPriceBox
     */
    private $plugin;

    protected function setUp(): void
    {
        $this->calculator = $this->createMock(Calculator::class);
        $this->formatter = $this->createMock(Formatter::class);
        $this->helper = $this->createMock(Data::class);
        $this->helper->method('isEnabled')->willReturn(true);
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(2);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $this->plugin = new FinalPriceBox(
            $this->calculator,
            $this->formatter,
            $this->helper,
            $storeManager,
            $this->createMock(LoggerInterface::class)
        );
    }

    /**
     * @param string $typeId
     * @param string|null $zone
     * @param string $priceCode
     * @param array $extra
     * @return Subject|MockObject
     */
    private function box($typeId, $zone, $priceCode = 'final_price', array $extra = [])
    {
        $product = $this->createMock(Product::class);
        $product->method('getTypeId')->willReturn($typeId);
        $product->method('getId')->willReturn(15);
        $price = $this->createMock(PriceInterface::class);
        $price->method('getPriceCode')->willReturn($priceCode);
        $data = array_merge(['zone' => $zone], $extra);
        $box = $this->createMock(Subject::class);
        $box->method('getSaleableItem')->willReturn($product);
        $box->method('getPrice')->willReturn($price);
        $box->method('getData')->willReturnCallback(function ($key) use (&$data) {
            return $data[$key] ?? null;
        });
        $box->method('setData')->willReturnCallback(function ($key, $value) use (&$data, $box) {
            $data[$key] = $value;

            return $box;
        });

        return $box;
    }

    public function testAppendsElementForSimpleInListing(): void
    {
        $result = $this->createMock(UnitPriceResult::class);
        $this->calculator->expects($this->once())->method('calculateForProduct')
            ->with($this->anything(), 2, false)->willReturn($result);
        $this->formatter->expects($this->once())->method('toHtml')->with($result, 15, false)->willReturn('<div/>');

        $box = $this->box('simple', 'item_list');

        $this->assertSame('<p>box</p><div/>', $this->plugin->afterToHtml($box, '<p>box</p>'));
    }

    public function testEmptyElementIsNotFlagged(): void
    {
        $this->formatter->method('toHtml')->willReturn('');

        $this->assertSame('<p>box</p>', $this->plugin->afterToHtml($this->box('simple', 'item_view'), '<p>box</p>'));
    }

    public function testEmptyResultReturnedUnchanged(): void
    {
        $this->calculator->expects($this->never())->method('calculateForProduct');

        $this->assertSame('', $this->plugin->afterToHtml($this->box('simple', 'item_view'), ''));
    }

    public function testOtherPriceCodeSkipped(): void
    {
        $this->calculator->expects($this->never())->method('calculateForProduct');

        $this->assertSame(
            'x',
            $this->plugin->afterToHtml($this->box('simple', 'item_view', 'configured_price'), 'x')
        );
    }

    public function testCloneBoxSkipped(): void
    {
        $this->calculator->expects($this->never())->method('calculateForProduct');

        $box = $this->box('simple', 'item_view', 'final_price', ['price_id_suffix' => '_clone']);

        $this->assertSame('x', $this->plugin->afterToHtml($box, 'x'));
    }

    public function testAppendedOnlyOncePerInstance(): void
    {
        $this->formatter->method('toHtml')->willReturn('<div/>');
        $box = $this->box('simple', 'item_view');

        $this->assertSame('x<div/>', $this->plugin->afterToHtml($box, 'x'));
        $this->assertSame('x', $this->plugin->afterToHtml($box, 'x'));
    }

    public function testBundleHiddenOutsideItemView(): void
    {
        $this->calculator->expects($this->never())->method('calculateForProduct');
        $this->formatter->expects($this->never())->method('toHtml');

        $this->assertSame('x', $this->plugin->afterToHtml($this->box('bundle', 'item_list'), 'x'));
    }

    public function testBundleInItemViewUsesBundleFlagAndPlaceholder(): void
    {
        $this->calculator->expects($this->once())->method('calculateForProduct')
            ->with($this->anything(), 2, true)->willReturn(null);
        $this->formatter->expects($this->once())->method('toHtml')->with(null, 15, true)->willReturn('<div></div>');

        $this->assertSame('x<div></div>', $this->plugin->afterToHtml($this->box('bundle', 'item_view'), 'x'));
    }

    public function testConfigurablePlaceholderInAnyZone(): void
    {
        $this->calculator->method('calculateForProduct')->with($this->anything(), 2, false)->willReturn(null);
        $this->formatter->expects($this->once())->method('toHtml')->with(null, 15, true)->willReturn('<div></div>');

        $box = $this->box('configurable', 'item_list');

        $this->assertSame('x<div></div>', $this->plugin->afterToHtml($box, 'x'));
    }

    public function testModuleDisabledAddsNothing(): void
    {
        $helper = $this->createMock(Data::class);
        $helper->method('isEnabled')->willReturn(false);
        $store = $this->createMock(StoreInterface::class);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $plugin = new FinalPriceBox(
            $this->calculator,
            $this->formatter,
            $helper,
            $storeManager,
            $this->createMock(LoggerInterface::class)
        );
        $this->formatter->expects($this->never())->method('toHtml');

        $this->assertSame('x', $plugin->afterToHtml($this->box('configurable', 'item_view'), 'x'));
    }

    public function testThrowableReturnsOriginal(): void
    {
        $this->calculator->method('calculateForProduct')->willThrowException(new \RuntimeException('boom'));

        $this->assertSame('x', $this->plugin->afterToHtml($this->box('simple', 'item_view'), 'x'));
    }
}
