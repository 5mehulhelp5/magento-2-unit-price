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

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Quote\Model\Quote\Item;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\Data\UnitPriceResult;
use Mageplaza\UnitPrice\Model\Formatter;
use Mageplaza\UnitPrice\Model\Resolver\CartItemUnitPrice;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CartItemUnitPriceTest extends TestCase
{
    /** @var Calculator|MockObject */
    private $calculator;

    /** @var Formatter|MockObject */
    private $formatter;

    /** @var LoggerInterface|MockObject */
    private $logger;

    /** @var CartItemUnitPrice */
    private $resolver;

    protected function setUp(): void
    {
        $this->calculator = $this->createMock(Calculator::class);
        $this->formatter = $this->createMock(Formatter::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->resolver = new CartItemUnitPrice($this->calculator, $this->formatter, $this->logger);
    }

    /**
     * @return object
     */
    private function context()
    {
        $store = new class {
            /**
             * @return int
             */
            public function getId()
            {
                return 2;
            }
        };
        $ext = new class ($store) {
            /**
             * @param object $store
             */
            public function __construct(private $store)
            {
            }

            /**
             * @return object
             */
            public function getStore()
            {
                return $this->store;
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
     * @return mixed
     */
    private function resolve($value)
    {
        return $this->resolver->resolve(
            $this->createMock(Field::class),
            $this->context(),
            $this->createMock(ResolveInfo::class),
            $value
        );
    }

    public function testReturnsData(): void
    {
        $item = $this->createMock(Item::class);
        $result = new UnitPriceResult(5.26, null, UnitPriceResult::TAX_EXCL, 1.0, 'kg', 'GBP');
        $this->calculator->expects($this->once())->method('calculateForQuoteItem')
            ->with($item)->willReturn($result);
        $this->formatter->method('format')->with($result, 2)->willReturn('£5.26 / 1 kg');

        $this->assertSame([
            'value' => ['value' => 5.26, 'currency' => 'GBP'],
            'value_excl_tax' => null,
            'reference_qty' => 1.0,
            'reference_unit' => 'kg',
            'label' => '£5.26 / 1 kg',
        ], $this->resolve(['model' => $item]));
    }

    public function testBothModeReturnsExclTax(): void
    {
        $result = new UnitPriceResult(9.6, 8.0, UnitPriceResult::TAX_BOTH, 1.0, 'kg', 'EUR');
        $this->calculator->method('calculateForQuoteItem')->willReturn($result);
        $this->formatter->method('format')->willReturn('x');

        $data = $this->resolve(['model' => $this->createMock(Item::class)]);
        $this->assertSame(['value' => 8.0, 'currency' => 'EUR'], $data['value_excl_tax']);
    }

    public function testNullCases(): void
    {
        $this->assertNull($this->resolve([]));
        $this->calculator->method('calculateForQuoteItem')->willReturn(null);
        $this->assertNull($this->resolve(['model' => $this->createMock(Item::class)]));
    }

    public function testThrowableIsSwallowedAndLogged(): void
    {
        $this->calculator->method('calculateForQuoteItem')->willThrowException(new \RuntimeException('x'));
        $this->logger->expects($this->once())->method('debug');

        $this->assertNull($this->resolve(['model' => $this->createMock(Item::class)]));
    }
}
