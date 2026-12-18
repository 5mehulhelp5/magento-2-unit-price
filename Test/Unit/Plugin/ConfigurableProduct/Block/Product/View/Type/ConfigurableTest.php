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

namespace Mageplaza\UnitPrice\Test\Unit\Plugin\ConfigurableProduct\Block\Product\View\Type;

use Magento\Catalog\Model\Product;
use Magento\ConfigurableProduct\Block\Product\View\Type\Configurable as Subject;
use Magento\Framework\DataObject;
use Magento\Framework\Escaper;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\ChildResolver;
use Mageplaza\UnitPrice\Model\Data\UnitPriceResult;
use Mageplaza\UnitPrice\Model\Formatter;
use Mageplaza\UnitPrice\Plugin\ConfigurableProduct\Block\Product\View\Type\Configurable;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ConfigurableTest extends TestCase
{
    /**
     * @var Data|MockObject
     */
    private $helper;

    /**
     * @var Calculator|MockObject
     */
    private $calculator;

    /**
     * @var ChildResolver|MockObject
     */
    private $childResolver;

    /**
     * @var Subject|MockObject
     */
    private $subject;

    /**
     * @var Product|MockObject
     */
    private $parent;

    /**
     * @var Configurable
     */
    private $plugin;

    protected function setUp(): void
    {
        $this->helper = $this->createMock(Data::class);
        $this->helper->method('isEnabled')->willReturn(true);
        $this->calculator = $this->createMock(Calculator::class);
        $formatter = $this->createMock(Formatter::class);
        $formatter->method('format')->willReturnCallback(
            function (UnitPriceResult $r) {
                return '€' . number_format($r->getValue(), 2) . ' / 1 kg & co';
            }
        );
        $this->childResolver = $this->createMock(ChildResolver::class);
        $escaper = $this->createMock(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(function ($s) {
            return htmlspecialchars($s, ENT_QUOTES);
        });
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $this->parent = $this->createMock(Product::class);
        $this->parent->method('getId')->willReturn(10);
        $this->subject = $this->createMock(Subject::class);
        $this->subject->method('getProduct')->willReturn($this->parent);

        $this->plugin = new Configurable(
            $this->helper,
            $this->calculator,
            $formatter,
            $this->childResolver,
            new Json(),
            $escaper,
            $storeManager,
            $this->createMock(LoggerInterface::class)
        );
    }

    private function makeResult(float $value): UnitPriceResult
    {
        return new UnitPriceResult($value, null, 'incl', 1.0, 'kg', 'EUR');
    }

    private function child(int $id, array $data = []): DataObject
    {
        return new DataObject(['id' => $id] + $data);
    }

    public function testAddsTextPerChildAndDefault(): void
    {
        $c1 = $this->child(11, ['mp_unit_qty' => 1]);
        $c2 = $this->child(12, ['mp_unit_qty' => 1]);
        $c3 = $this->child(13, ['mp_unit_qty' => null]);
        $this->subject->method('getAllowProducts')->willReturn([$c1, $c2, $c3]);
        $this->calculator->method('calculateForProduct')->willReturnCallback(
            function ($product) use ($c1, $c2) {
                if ($product === $c1) {
                    return $this->makeResult(7.0);
                }
                if ($product === $c2) {
                    return $this->makeResult(12.0);
                }

                return $product === $this->parent ? $this->makeResult(12.0) : null;
            }
        );
        $this->childResolver->expects($this->once())->method('preload')->with([10], 1);

        $out = json_decode($this->plugin->afterGetJsonConfig($this->subject, '{"productId":"10"}'), true);

        $this->assertSame('10', $out['productId']);
        $this->assertSame(
            [
                '11' => '€7.00 / 1 kg &amp; co',
                '12' => '€12.00 / 1 kg &amp; co',
                '13' => '',
                'default' => '€12.00 / 1 kg &amp; co',
            ],
            $out['mpUnitPrice']
        );
    }

    public function testPreloadedDataIsCopiedToChildren(): void
    {
        $child = $this->child(11);
        $this->subject->method('getAllowProducts')->willReturn([$child]);
        $this->childResolver->method('getChildUnitData')->with(11)
            ->willReturn(['qty' => 500.0, 'code' => 'g', 'enabled' => true]);
        $this->calculator->method('calculateForProduct')->willReturn(null);

        $this->plugin->afterGetJsonConfig($this->subject, '{}');

        $this->assertSame(500.0, $child->getData('mp_unit_qty'));
        $this->assertSame(1, $child->getData('mp_unit_type'));
        $this->assertSame(1, $child->getData('mp_unit_enabled'));
    }

    public function testDisabledFlagFromPreloadedData(): void
    {
        $child = $this->child(11);
        $this->subject->method('getAllowProducts')->willReturn([$child]);
        $this->childResolver->method('getChildUnitData')
            ->willReturn(['qty' => 2.0, 'code' => 'kg', 'enabled' => false]);
        $this->calculator->method('calculateForProduct')->willReturn(null);

        $this->plugin->afterGetJsonConfig($this->subject, '{}');

        $this->assertSame(0, $child->getData('mp_unit_enabled'));
        $this->assertSame(2, $child->getData('mp_unit_type'));
    }

    public function testModuleDisabledReturnsOriginal(): void
    {
        $helper = $this->createMock(Data::class);
        $helper->method('isEnabled')->willReturn(false);
        $plugin = $this->buildWith($helper);
        $this->calculator->expects($this->never())->method('calculateForProduct');

        $this->assertSame('{"a":1}', $plugin->afterGetJsonConfig($this->subject, '{"a":1}'));
    }

    public function testInvalidJsonReturnsOriginal(): void
    {
        $this->assertSame('not json', $this->plugin->afterGetJsonConfig($this->subject, 'not json'));
    }

    public function testCalculatorFailureReturnsOriginal(): void
    {
        $this->subject->method('getAllowProducts')->willReturn([$this->child(11, ['mp_unit_qty' => 1])]);
        $this->calculator->method('calculateForProduct')->willThrowException(new \RuntimeException('boom'));

        $this->assertSame('{"a":1}', $this->plugin->afterGetJsonConfig($this->subject, '{"a":1}'));
    }

    private function buildWith(Data $helper): Configurable
    {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        return new Configurable(
            $helper,
            $this->calculator,
            $this->createMock(Formatter::class),
            $this->childResolver,
            new Json(),
            $this->createMock(Escaper::class),
            $storeManager,
            $this->createMock(LoggerInterface::class)
        );
    }

    public function testHyvaSkipFlagReturnsOriginal(): void
    {
        $this->subject->method('getData')->with('mp_unit_price_skip')->willReturn(true);
        $this->subject->expects($this->never())->method('getAllowProducts');

        $this->assertSame('{"a":1}', $this->plugin->afterGetJsonConfig($this->subject, '{"a":1}'));
    }
}
