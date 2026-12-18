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

use Magento\Bundle\Block\Adminhtml\Sales\Order\Items\Renderer as BundleRenderer;
use Magento\Sales\Block\Adminhtml\Items\Renderer\DefaultRenderer;
use Magento\Sales\Block\Adminhtml\Order\Creditmemo\Create\Items as CreditmemoCreateItems;
use Magento\Sales\Block\Adminhtml\Order\Invoice\View\Items as InvoiceViewItems;
use Magento\Sales\Block\Adminhtml\Order\View\Items as OrderViewItems;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Invoice\Item as InvoiceItem;
use Magento\Sales\Model\Order\Item as OrderItem;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Plugin\Adminhtml\ItemsCell;
use Mageplaza\UnitPrice\ViewModel\UnitPrice;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ItemsCellTest extends TestCase
{
    private const ROW = '<tr><td class="col-total last">1</td></tr>';

    /**
     * @param bool $enabled
     * @param string $html
     * @return ItemsCell
     */
    private function plugin($enabled = true, $html = '<span class="mp-unit-price">€8.00 / 1 kg</span>')
    {
        $helper = $this->createStub(Data::class);
        $helper->method('isEnabled')->willReturn($enabled);
        $viewModel = $this->createStub(UnitPrice::class);
        $viewModel->method('getOrderItemHtml')->willReturn($html);

        return new ItemsCell($viewModel, $helper, $this->createStub(LoggerInterface::class));
    }

    /**
     * @param string $class
     * @return DefaultRenderer
     */
    private function renderer($class, $parentClass = InvoiceViewItems::class)
    {
        $parent = $this->createStub($parentClass);
        $parent->method('getOrder')->willReturn($this->createStub(Order::class));
        $item = $this->createStub(InvoiceItem::class);
        $item->method('getOrderItem')->willReturn($this->createStub(OrderItem::class));
        $renderer = $this->createStub($class);
        $renderer->method('getParentBlock')->willReturn($parent);
        $renderer->method('getItem')->willReturn($item);

        return $renderer;
    }

    public function testInsertsCellBeforeRowEnd()
    {
        $result = $this->plugin()->afterToHtml($this->renderer(DefaultRenderer::class), self::ROW);

        $this->assertSame(
            '<tr><td class="col-total last">1</td>'
            . '<td class="col-mp-unit-price"><span class="mp-unit-price">€8.00 / 1 kg</span></td></tr>',
            $result
        );
    }

    public function testEmptyHtmlGivesEmptyCell()
    {
        $result = $this->plugin(true, '')->afterToHtml($this->renderer(DefaultRenderer::class), self::ROW);

        $this->assertStringContainsString('<td class="col-mp-unit-price"></td></tr>', $result);
    }

    public function testCreditmemoCreateParentWorks()
    {
        $renderer = $this->renderer(DefaultRenderer::class, CreditmemoCreateItems::class);

        $this->assertStringContainsString(
            'col-mp-unit-price',
            $this->plugin()->afterToHtml($renderer, self::ROW)
        );
    }

    public function testOtherParentIsSkipped()
    {
        $renderer = $this->renderer(DefaultRenderer::class, OrderViewItems::class);

        $this->assertSame(self::ROW, $this->plugin()->afterToHtml($renderer, self::ROW));
    }

    public function testBundleRendererIsSkipped()
    {
        $this->assertSame(self::ROW, $this->plugin()->afterToHtml($this->renderer(BundleRenderer::class), self::ROW));
    }

    public function testDisabledIsSkipped()
    {
        $this->assertSame(
            self::ROW,
            $this->plugin(false)->afterToHtml($this->renderer(DefaultRenderer::class), self::ROW)
        );
    }

    public function testNestedTableRowsAreIgnored()
    {
        $html = '<tr><td class="col-qty"><table><tr><th>Ordered</th><td>1</td></tr></table></td>'
            . '<td class="col-total last">1</td></tr>';

        $result = $this->plugin()->afterToHtml($this->renderer(DefaultRenderer::class), $html);

        $this->assertStringEndsWith(
            '<td class="col-total last">1</td><td class="col-mp-unit-price"><span class="mp-unit-price">'
            . '€8.00 / 1 kg</span></td></tr>',
            $result
        );
        $this->assertStringContainsString('<td>1</td></tr></table>', $result);
    }

    public function testUnclosedRowGetsCellAppended()
    {
        $html = '<tr><td class="col-total last">1</td>' . "\n";

        $result = $this->plugin()->afterToHtml($this->renderer(DefaultRenderer::class), $html);

        $this->assertSame(
            '<tr><td class="col-total last">1</td>'
            . '<td class="col-mp-unit-price"><span class="mp-unit-price">€8.00 / 1 kg</span></td>' . "\n",
            $result
        );
    }

    public function testOutputNotEndingWithRowIsSkipped()
    {
        $html = '<div>x</div>';

        $this->assertSame($html, $this->plugin()->afterToHtml($this->renderer(DefaultRenderer::class), $html));
    }

    public function testErrorReturnsOriginal()
    {
        $renderer = $this->createStub(DefaultRenderer::class);
        $renderer->method('getParentBlock')->willThrowException(new \RuntimeException('boom'));

        $this->assertSame(self::ROW, $this->plugin()->afterToHtml($renderer, self::ROW));
    }
}
