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

use Magento\Checkout\CustomerData\Cart as CartSection;
use Magento\Framework\Escaper;
use Mageplaza\UnitPrice\Plugin\Checkout\CustomerData\Cart;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CartTest extends TestCase
{
    /**
     * @var Cart
     */
    private $plugin;

    protected function setUp(): void
    {
        $escaper = $this->createMock(Escaper::class);
        $escaper->method('escapeHtml')->willReturnCallback(function ($s) {
            return htmlspecialchars($s, ENT_QUOTES);
        });
        $this->plugin = new Cart($escaper, $this->createMock(LoggerInterface::class));
    }

    /**
     * @param array $result
     * @return array
     */
    private function section(array $result)
    {
        return $this->plugin->afterGetSectionData($this->createMock(CartSection::class), $result);
    }

    public function testAppendsAfterTaxHtml()
    {
        $result = $this->section(['items' => [
            [
                'item_id' => 1,
                'product_id' => 5,
                'product_price' => '<span>€4.00</span>',
                'mp_unit_price' => '€8.00 / 1 kg',
            ],
        ]]);

        $this->assertSame(
            '<span>€4.00</span><div class="mp-unit-price text-sm text-gray-600" data-role="mp-unit-price" data-product-id="5">'
            . '€8.00 / 1 kg</div>',
            $result['items'][0]['product_price']
        );
    }

    public function testEscapesText()
    {
        $result = $this->section(['items' => [
            ['product_id' => 5, 'product_price' => '', 'mp_unit_price' => '<b>&</b>'],
        ]]);

        $this->assertStringContainsString('&lt;b&gt;&amp;&lt;/b&gt;', $result['items'][0]['product_price']);
    }

    public function testSkipsEmptyAndAlreadyAppended()
    {
        $items = [
            ['product_id' => 1, 'product_price' => 'a', 'mp_unit_price' => ''],
            ['product_id' => 2, 'product_price' => 'b'],
            ['product_id' => 3, 'product_price' => 'c<div data-role="mp-unit-price"></div>', 'mp_unit_price' => 'x'],
        ];

        $this->assertSame(['items' => $items], $this->section(['items' => $items]));
    }

    public function testNoItemsUntouched()
    {
        $this->assertSame(['items' => []], $this->section(['items' => []]));
        $this->assertSame(['subtotal' => 1], $this->section(['subtotal' => 1]));
    }

    public function testThrowableKeepsResultAndIsLogged()
    {
        $escaper = $this->createMock(Escaper::class);
        $escaper->method('escapeHtml')->willThrowException(new \Error('boom'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('debug')->with(
            $this->stringStartsWith('Mageplaza_UnitPrice '),
            $this->callback(function ($context) {
                return $context['exception'] instanceof \Error;
            })
        );
        $plugin = new Cart($escaper, $logger);
        $items = [['product_id' => 5, 'product_price' => 'a', 'mp_unit_price' => 'x']];

        $this->assertSame(
            ['items' => $items],
            $plugin->afterGetSectionData($this->createMock(CartSection::class), ['items' => $items])
        );
    }
}
