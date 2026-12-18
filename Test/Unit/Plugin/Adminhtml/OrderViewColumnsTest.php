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

namespace Mageplaza\UnitPrice\Test\Unit\Plugin\Adminhtml;

use Magento\Sales\Block\Adminhtml\Order\View\Items;
use Magento\Sales\Model\Order;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Plugin\Adminhtml\OrderViewColumns;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class OrderViewColumnsTest extends TestCase
{
    private const COLUMNS = ['product' => 'Product', 'total' => 'Row Total', 'mp_unit_price' => 'Unit Price'];

    /**
     * @param bool $enabled
     * @return OrderViewColumns
     */
    private function plugin($enabled)
    {
        $helper = $this->createStub(Data::class);
        $helper->method('isEnabled')->willReturn($enabled);

        return new OrderViewColumns($helper, $this->createStub(LoggerInterface::class));
    }

    /**
     * @param Order|null $order
     * @return Items
     */
    private function block($order)
    {
        $block = $this->createStub(Items::class);
        $block->method('getOrder')->willReturn($order);

        return $block;
    }

    public function testKeepsColumnWhenEnabled(): void
    {
        $result = $this->plugin(true)->afterGetColumns($this->block($this->createStub(Order::class)), self::COLUMNS);
        $this->assertSame(self::COLUMNS, $result);
    }

    public function testRemovesColumnWhenDisabledForOrderStore(): void
    {
        $result = $this->plugin(false)->afterGetColumns($this->block($this->createStub(Order::class)), self::COLUMNS);
        $this->assertArrayNotHasKey('mp_unit_price', $result);
        $this->assertCount(2, $result);
    }

    public function testRemovesColumnWithoutOrder(): void
    {
        $result = $this->plugin(true)->afterGetColumns($this->block(null), self::COLUMNS);
        $this->assertArrayNotHasKey('mp_unit_price', $result);
    }

    public function testOtherColumnsUntouched(): void
    {
        $columns = ['product' => 'Product'];
        $this->assertSame($columns, $this->plugin(false)->afterGetColumns($this->block(null), $columns));
    }

    public function testExceptionReturnsOriginal(): void
    {
        $block = $this->createStub(Items::class);
        $block->method('getOrder')->willThrowException(new \RuntimeException('boom'));
        $this->assertSame(self::COLUMNS, $this->plugin(true)->afterGetColumns($block, self::COLUMNS));
    }
}
