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

namespace Mageplaza\UnitPrice\Test\Unit\Plugin\Hyva\Checkout;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Escaper;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\Data\UnitPriceResult;
use Mageplaza\UnitPrice\Model\Formatter;
use Mageplaza\UnitPrice\Plugin\Hyva\Checkout\CartItems;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CartItemsTest extends TestCase
{
    /**
     * @var CheckoutSession|MockObject
     */
    private $session;

    /**
     * @var Calculator|MockObject
     */
    private $calculator;

    /**
     * @var Formatter|MockObject
     */
    private $formatter;

    /**
     * @var Quote|MockObject
     */
    private $quote;

    /**
     * @var CartItems
     */
    private $plugin;

    protected function setUp(): void
    {
        $this->quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getItemById', 'getStoreId'])
            ->getMock();
        $this->quote->method('getStoreId')->willReturn(1);
        $this->session = $this->getMockBuilder(CheckoutSession::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getQuote'])
            ->getMock();
        $this->session->method('getQuote')->willReturn($this->quote);
        $this->calculator = $this->createMock(Calculator::class);
        $this->formatter = $this->createMock(Formatter::class);
        $escaper = $this->createMock(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(function ($s) {
            return htmlspecialchars((string) $s, ENT_QUOTES);
        });
        $this->plugin = new CartItems(
            $this->session,
            $this->calculator,
            $this->formatter,
            $escaper,
            $this->createMock(LoggerInterface::class)
        );
    }

    private function item(): Item
    {
        return $this->getMockBuilder(Item::class)->disableOriginalConstructor()->getMock();
    }

    public function testAddsOptionRowAndKeepsExistingOptions(): void
    {
        $quoteItem = $this->item();
        $this->quote->method('getItemById')->with(5)->willReturn($quoteItem);
        $unit = $this->createMock(UnitPriceResult::class);
        $this->calculator->method('calculateForQuoteItem')->with($quoteItem)->willReturn($unit);
        $this->formatter->method('format')->with($unit, 1)->willReturn('€8.00 / 1 kg');
        $subject = new \stdClass();

        $data = [
            ['item_id' => 5, 'options' => [['label' => 'Size', 'value' => 'L']]],
        ];
        $result = $this->plugin->afterGetQuoteItemData($subject, $data);

        $this->assertCount(2, $result[0]['options']);
        $this->assertSame('Size', $result[0]['options'][0]['label']);
        $this->assertSame('Unit price', (string) $result[0]['options'][1]['label']);
        $this->assertSame('€8.00 / 1 kg', $result[0]['options'][1]['value']);
    }

    public function testCreatesOptionsArrayAndEscapesValue(): void
    {
        $this->quote->method('getItemById')->willReturn($this->item());
        $this->calculator->method('calculateForQuoteItem')
            ->willReturn($this->createMock(UnitPriceResult::class));
        $this->formatter->method('format')->willReturn('<b>x</b>');

        $result = $this->plugin->afterGetQuoteItemData(new \stdClass(), [['item_id' => 1]]);

        $this->assertSame('&lt;b&gt;x&lt;/b&gt;', $result[0]['options'][0]['value']);
    }

    public function testNullResultAddsNothing(): void
    {
        $this->quote->method('getItemById')->willReturn($this->item());
        $this->calculator->method('calculateForQuoteItem')->willReturn(null);
        $data = [['item_id' => 1, 'options' => []]];

        $this->assertSame($data, $this->plugin->afterGetQuoteItemData(new \stdClass(), $data));
    }

    public function testEmptyFormattedTextAddsNothing(): void
    {
        $this->quote->method('getItemById')->willReturn($this->item());
        $this->calculator->method('calculateForQuoteItem')
            ->willReturn($this->createMock(UnitPriceResult::class));
        $this->formatter->method('format')->willReturn('');
        $data = [['item_id' => 1]];

        $this->assertSame($data, $this->plugin->afterGetQuoteItemData(new \stdClass(), $data));
    }

    public function testMissingItemIdOrQuoteItemIsSkipped(): void
    {
        $this->quote->method('getItemById')->willReturn(null);
        $this->calculator->expects($this->never())->method('calculateForQuoteItem');
        $data = [['sku' => 'a'], ['item_id' => 9]];

        $this->assertSame($data, $this->plugin->afterGetQuoteItemData(new \stdClass(), $data));
    }

    public function testNullAndEmptyResultReturnedUnchanged(): void
    {
        $this->assertNull($this->plugin->afterGetQuoteItemData(new \stdClass(), null));
        $this->assertSame([], $this->plugin->afterGetQuoteItemData(new \stdClass(), []));
    }

    public function testExceptionPerItemKeepsOtherItems(): void
    {
        $first = $this->item();
        $second = $this->item();
        $this->quote->method('getItemById')->willReturnMap([[1, $first], [2, $second]]);
        $unit = $this->createMock(UnitPriceResult::class);
        $this->calculator->method('calculateForQuoteItem')->willReturnCallback(
            function ($item) use ($first, $unit) {
                if ($item === $first) {
                    throw new \RuntimeException('boom');
                }

                return $unit;
            }
        );
        $this->formatter->method('format')->willReturn('x');

        $result = $this->plugin->afterGetQuoteItemData(new \stdClass(), [['item_id' => 1], ['item_id' => 2]]);

        $this->assertArrayNotHasKey('options', $result[0]);
        $this->assertCount(1, $result[1]['options']);
    }

    public function testSessionFailureReturnsOriginal(): void
    {
        $session = $this->getMockBuilder(CheckoutSession::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getQuote'])
            ->getMock();
        $session->method('getQuote')->willThrowException(new \RuntimeException('x'));
        $plugin = new CartItems(
            $session,
            $this->calculator,
            $this->formatter,
            $this->createMock(Escaper::class),
            $this->createMock(LoggerInterface::class)
        );
        $data = [['item_id' => 1]];

        $this->assertSame($data, $plugin->afterGetQuoteItemData(new \stdClass(), $data));
    }
}
