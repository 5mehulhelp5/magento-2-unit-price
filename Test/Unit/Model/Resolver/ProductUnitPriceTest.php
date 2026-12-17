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

namespace Mageplaza\UnitPrice\Test\Unit\Model\Resolver;

use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\Data\UnitPriceResult;
use Mageplaza\UnitPrice\Model\Formatter;
use Mageplaza\UnitPrice\Model\Resolver\ProductUnitPrice;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ProductUnitPriceTest extends TestCase
{
    /** @var Calculator|MockObject */
    private $calculator;

    /** @var Formatter|MockObject */
    private $formatter;

    /** @var LoggerInterface|MockObject */
    private $logger;

    /** @var ProductUnitPrice */
    private $resolver;

    protected function setUp(): void
    {
        $this->calculator = $this->createMock(Calculator::class);
        $this->formatter = $this->createMock(Formatter::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->resolver = new ProductUnitPrice($this->calculator, $this->formatter, $this->logger);
    }

    /**
     * @param mixed $groupId
     * @return object
     */
    private function context($groupId)
    {
        $store = new class {
            /**
             * @return int
             */
            public function getId()
            {
                return 3;
            }
        };
        $ext = new class ($store, $groupId) {
            /**
             * @param object $store
             * @param mixed $groupId
             */
            public function __construct(private $store, private $groupId)
            {
            }

            /**
             * @return object
             */
            public function getStore()
            {
                return $this->store;
            }

            /**
             * @return mixed
             */
            public function getCustomerGroupId()
            {
                return $this->groupId;
            }
        };

        return new class ($ext) {
            /**
             * @param object $ext
             */
            public function __construct(private $ext)
            {
            }

            /**
             * @return object
             */
            public function getExtensionAttributes()
            {
                return $this->ext;
            }
        };
    }

    /**
     * @param array|null $value
     * @param mixed $context
     * @return mixed
     */
    private function resolve($value, $context)
    {
        return $this->resolver->resolve(
            $this->createMock(Field::class),
            $context,
            $this->createMock(ResolveInfo::class),
            $value
        );
    }

    public function testReturnsMoneyAndLabel(): void
    {
        $product = new DataObject();
        $result = new UnitPriceResult(8.0, null, UnitPriceResult::TAX_INCL, 1.0, 'kg', 'EUR');
        $this->calculator->expects($this->once())->method('calculateForProduct')
            ->with($product, 3, false)->willReturn($result);
        $this->formatter->method('format')->with($result, 3)->willReturn('€8.00 / 1 kg');

        $this->assertSame([
            'value' => ['value' => 8.0, 'currency' => 'EUR'],
            'value_excl_tax' => null,
            'reference_qty' => 1.0,
            'reference_unit' => 'kg',
            'label' => '€8.00 / 1 kg',
        ], $this->resolve(['model' => $product], $this->context(1)));
        $this->assertSame(1, $product->getData('customer_group_id'));
    }

    public function testBothModeReturnsExclTax(): void
    {
        $product = $this->createMock(Product::class);
        $result = new UnitPriceResult(9.6, 8.0, UnitPriceResult::TAX_BOTH, 100.0, 'g', 'EUR');
        $this->calculator->method('calculateForProduct')->willReturn($result);
        $this->formatter->method('format')->willReturn('label');

        $data = $this->resolve(['model' => $product], $this->context(null));
        $this->assertSame(['value' => 8.0, 'currency' => 'EUR'], $data['value_excl_tax']);
        $this->assertSame(100.0, $data['reference_qty']);
    }

    public function testNullGroupDoesNotOverrideProductGroup(): void
    {
        $product = new DataObject(['customer_group_id' => 4]);
        $this->calculator->method('calculateForProduct')->willReturn(null);

        $this->assertNull($this->resolve(['model' => $product], $this->context(null)));
        $this->assertSame(4, $product->getData('customer_group_id'));
    }

    public function testNullWhenNoModelOrNoResult(): void
    {
        $this->assertNull($this->resolve([], $this->context(0)));
        $this->assertNull($this->resolve(null, $this->context(0)));
        $this->calculator->method('calculateForProduct')->willReturn(null);
        $this->assertNull($this->resolve(['model' => $this->createMock(Product::class)], $this->context(0)));
    }

    public function testNullWhenLabelEmpty(): void
    {
        $result = new UnitPriceResult(8.0, null, UnitPriceResult::TAX_INCL, 1.0, 'kg', 'EUR');
        $this->calculator->method('calculateForProduct')->willReturn($result);
        $this->formatter->method('format')->willReturn('');

        $this->assertNull($this->resolve(['model' => $this->createMock(Product::class)], $this->context(0)));
    }

    public function testThrowableIsSwallowedAndLogged(): void
    {
        $this->calculator->method('calculateForProduct')->willThrowException(new \RuntimeException('x'));
        $this->logger->expects($this->once())->method('debug');

        $this->assertNull($this->resolve(['model' => $this->createMock(Product::class)], $this->context(0)));
    }
}
