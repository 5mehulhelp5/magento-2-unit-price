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

namespace Mageplaza\UnitPrice\Test\Unit\ViewModel;

use Magento\Framework\Escaper;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo\Item as CreditmemoItem;
use Magento\Sales\Model\Order\Invoice\Item as InvoiceItem;
use Magento\Sales\Model\Order\Item as OrderItem;
use Mageplaza\UnitPrice\Model\Formatter;
use Mageplaza\UnitPrice\Model\OrderSnapshot;
use Mageplaza\UnitPrice\ViewModel\UnitPrice;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class UnitPriceTest extends TestCase
{
    private const SNAP = '{"v":"8.00","x":null,"t":"excl","q":"1","u":"kg","c":"EUR"}';

    /**
     * @var OrderSnapshot|MockObject
     */
    private $snapshot;

    /**
     * @var Formatter|MockObject
     */
    private $formatter;

    /**
     * @var UnitPrice
     */
    private $viewModel;

    /**
     * @var \Mageplaza\UnitPrice\Helper\Data|\PHPUnit\Framework\MockObject\MockObject
     */
    private $helper;

    protected function setUp(): void
    {
        $this->helper = $this->createMock(\Mageplaza\UnitPrice\Helper\Data::class);
        $this->helper->method('isEnabled')->willReturnCallback(fn ($storeId) => (int) $storeId !== 99);
        $this->snapshot = $this->createMock(OrderSnapshot::class);
        $this->formatter = $this->createMock(Formatter::class);
        $escaper = $this->createMock(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(function ($s) {
            return htmlspecialchars($s, ENT_QUOTES);
        });
        $this->viewModel = new UnitPrice(
            $this->snapshot,
            $this->formatter,
            $escaper,
            $this->createMock(LoggerInterface::class),
            $this->helper
        );
    }

    /**
     * @return OrderItem
     */
    private function orderItem()
    {
        $order = $this->createMock(Order::class);
        $order->method('getStoreId')->willReturn(3);
        $item = $this->getMockBuilder(OrderItem::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $item->setOrder($order);

        return $item;
    }

    public function testHiddenWhenModuleDisabledForOrderStore()
    {
        $order = $this->createMock(Order::class);
        $order->method('getStoreId')->willReturn(99);
        $item = $this->getMockBuilder(OrderItem::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $item->setOrder($order);
        $this->snapshot->method('readObject')->willReturn(json_decode(self::SNAP));
        $this->formatter->expects($this->never())->method('formatSnapshot');

        $this->assertSame('', $this->viewModel->getOrderItemHtml($item));
    }

    public function testOrderItemHtml()
    {
        $item = $this->orderItem();
        $this->snapshot->method('readObject')->with($item)->willReturn(json_decode(self::SNAP));
        $this->formatter->expects($this->once())->method('formatSnapshot')
            ->with(json_encode(json_decode(self::SNAP)), 3)
            ->willReturn('€8.00 / 1 kg');

        $this->assertSame(
            '<span class="mp-unit-price">€8.00 / 1 kg</span>',
            $this->viewModel->getOrderItemHtml($item)
        );
    }

    public function testOutputIsEscaped()
    {
        $item = $this->orderItem();
        $this->snapshot->method('readObject')->willReturn(json_decode(self::SNAP));
        $this->formatter->method('formatSnapshot')->willReturn('<b>x</b>');

        $this->assertSame(
            '<span class="mp-unit-price">&lt;b&gt;x&lt;/b&gt;</span>',
            $this->viewModel->getOrderItemHtml($item)
        );
    }

    public function testInvoiceAndCreditmemoItemsUseOrderItem()
    {
        $orderItem = $this->orderItem();
        $this->snapshot->expects($this->exactly(2))->method('readObject')->with($orderItem)
            ->willReturn(json_decode(self::SNAP));
        $this->formatter->method('formatSnapshot')->willReturn('€8.00 / 1 kg');
        $invoiceItem = $this->createMock(InvoiceItem::class);
        $invoiceItem->method('getOrderItem')->willReturn($orderItem);
        $memoItem = $this->createMock(CreditmemoItem::class);
        $memoItem->method('getOrderItem')->willReturn($orderItem);

        $this->assertNotSame('', $this->viewModel->getOrderItemHtml($invoiceItem));
        $this->assertNotSame('', $this->viewModel->getOrderItemHtml($memoItem));
    }

    public function testEmptyWhenNoSnapshotOrNoItem()
    {
        $this->snapshot->method('readObject')->willReturn(null);

        $this->assertSame('', $this->viewModel->getOrderItemHtml($this->orderItem()));
        $this->assertSame('', $this->viewModel->getOrderItemHtml(null));
    }

    public function testEmptyWhenFormatterReturnsEmpty()
    {
        $this->snapshot->method('readObject')->willReturn(json_decode(self::SNAP));
        $this->formatter->method('formatSnapshot')->willReturn('');

        $this->assertSame('', $this->viewModel->getOrderItemHtml($this->orderItem()));
    }

    public function testEmptyOnException()
    {
        $this->snapshot->method('readObject')->willThrowException(new \RuntimeException('boom'));

        $this->assertSame('', $this->viewModel->getOrderItemHtml($this->orderItem()));
    }
}
