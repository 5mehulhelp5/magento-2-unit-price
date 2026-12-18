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

use Magento\Framework\Escaper;
use Magento\Sales\Block\Adminhtml\Order\Invoice\View\Items;
use Magento\Sales\Model\Order;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Plugin\Adminhtml\ItemsHeader;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ItemsHeaderTest extends TestCase
{
    private const HTML = '<table><thead><tr class="headings"><th>A</th></tr></thead>'
        . '<tbody><tr><td>x</td></tr></tbody></table>';

    /**
     * @param bool $enabled
     * @param bool $hasOrder
     * @return ItemsHeader
     */
    private function plugin($enabled, $hasOrder = true)
    {
        $helper = $this->createStub(Data::class);
        $helper->method('isEnabled')->willReturn($enabled);

        return new ItemsHeader($helper, new Escaper(), $this->createStub(LoggerInterface::class));
    }

    /**
     * @param bool $hasOrder
     * @return Items
     */
    private function block($hasOrder = true)
    {
        $order = $hasOrder ? $this->createStub(Order::class) : null;
        $block = $this->createStub(Items::class);
        $block->method('getOrder')->willReturn($order);

        return $block;
    }

    public function testInsertsHeaderBeforeLastRowOfThead()
    {
        $result = $this->plugin(true)->afterToHtml($this->block(), self::HTML);

        $this->assertStringContainsString(
            '<th>A</th><th class="col-mp-unit-price"><span>Unit Price</span></th></tr></thead>',
            $result
        );
        $this->assertSame(1, substr_count($result, 'col-mp-unit-price'));
    }

    public function testDisabledReturnsOriginal()
    {
        $this->assertSame(self::HTML, $this->plugin(false)->afterToHtml($this->block(), self::HTML));
    }

    public function testNoOrderReturnsOriginal()
    {
        $this->assertSame(self::HTML, $this->plugin(true)->afterToHtml($this->block(false), self::HTML));
    }

    public function testNoTheadReturnsOriginal()
    {
        $html = '<table><tr><td>x</td></tr></table>';

        $this->assertSame($html, $this->plugin(true)->afterToHtml($this->block(), $html));
    }

    public function testErrorReturnsOriginal()
    {
        $block = $this->createStub(Items::class);
        $block->method('getOrder')->willThrowException(new \RuntimeException('boom'));

        $this->assertSame(self::HTML, $this->plugin(true)->afterToHtml($block, self::HTML));
    }
}
