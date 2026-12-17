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

namespace Mageplaza\UnitPrice\Test\Unit\Plugin\Checkout\CustomerData;

use Magento\Checkout\CustomerData\ItemPoolInterface;
use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote\Item;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\Data\UnitPriceResult;
use Mageplaza\UnitPrice\Model\Formatter;
use Mageplaza\UnitPrice\Plugin\Checkout\CustomerData\ItemPool;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ItemPoolTest extends TestCase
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
     * @var ItemPool
     */
    private $plugin;

    protected function setUp(): void
    {
        $this->calculator = $this->createMock(Calculator::class);
        $this->formatter = $this->createMock(Formatter::class);
        $this->plugin = new ItemPool($this->calculator, $this->formatter, $this->createMock(LoggerInterface::class));
    }

    public function testAddsKeyOnly()
    {
        $item = new DataObject(['product_id' => 5]);
        $unit = new UnitPriceResult(8.0, null, 'incl', 1.0, 'kg', 'EUR');
        $this->calculator->method('calculateForQuoteItem')->willReturn($unit);
        $this->formatter->method('format')->willReturn('€8.00 / 1 kg');

        $result = $this->plugin->afterGetItemData(
            $this->createMock(ItemPoolInterface::class),
            ['item_id' => 3, 'product_price' => '<span>€4.00</span>'],
            $item
        );

        $this->assertSame('€8.00 / 1 kg', $result['mp_unit_price']);
        $this->assertSame('<span>€4.00</span>', $result['product_price']);
    }

    public function testUntouchedWhenNoUnitPrice()
    {
        $this->calculator->method('calculateForQuoteItem')->willReturn(null);
        $data = ['item_id' => 3, 'product_price' => '<span>€4.00</span>'];

        $result = $this->plugin->afterGetItemData(
            $this->createMock(ItemPoolInterface::class),
            $data,
            $this->createMock(Item::class)
        );

        $this->assertSame($data, $result);
    }

    public function testUntouchedWhenCalculatorThrows()
    {
        $this->calculator->method('calculateForQuoteItem')->willThrowException(new \RuntimeException('boom'));
        $data = ['item_id' => 3];

        $result = $this->plugin->afterGetItemData(
            $this->createMock(ItemPoolInterface::class),
            $data,
            $this->createMock(Item::class)
        );

        $this->assertSame($data, $result);
    }
}
