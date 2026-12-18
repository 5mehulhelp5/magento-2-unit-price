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

namespace Mageplaza\UnitPrice\Test\Unit\Plugin\Checkout\Block\Cart\Item;

use Magento\Checkout\Block\Cart\Item\Renderer as ItemRenderer;
use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote\Item;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\Data\UnitPriceResult;
use Mageplaza\UnitPrice\Model\Formatter;
use Mageplaza\UnitPrice\Plugin\Checkout\Block\Cart\Item\Renderer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class RendererTest extends TestCase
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
     * @var Renderer
     */
    private $plugin;

    protected function setUp(): void
    {
        $this->calculator = $this->createMock(Calculator::class);
        $this->formatter = $this->createMock(Formatter::class);
        $this->plugin = new Renderer($this->calculator, $this->formatter, $this->createMock(LoggerInterface::class));
    }

    public function testAppendsOnce()
    {
        $item = new DataObject(['product_id' => 7]);
        $unit = new UnitPriceResult(8.0, null, 'incl', 1.0, 'kg', 'EUR');
        $this->calculator->expects($this->once())->method('calculateForQuoteItem')->willReturn($unit);
        $this->formatter->method('toInlineHtml')->with($unit, 7)->willReturn('<div>U</div>');

        $this->assertSame(
            '<span>price</span><div>U</div>',
            $this->plugin->afterGetUnitPriceHtml($this->createMock(ItemRenderer::class), '<span>price</span>', $item)
        );
    }

    public function testNoUnitPriceKeepsResult()
    {
        $this->calculator->method('calculateForQuoteItem')->willReturn(null);

        $this->assertSame(
            '<span>price</span>',
            $this->plugin->afterGetUnitPriceHtml(
                $this->createMock(ItemRenderer::class),
                '<span>price</span>',
                $this->createMock(Item::class)
            )
        );
    }

    public function testThrowableKeepsResult()
    {
        $this->calculator->method('calculateForQuoteItem')->willThrowException(new \Error('boom'));

        $this->assertSame(
            'x',
            $this->plugin->afterGetUnitPriceHtml(
                $this->createMock(ItemRenderer::class),
                'x',
                $this->createMock(Item::class)
            )
        );
    }
}
