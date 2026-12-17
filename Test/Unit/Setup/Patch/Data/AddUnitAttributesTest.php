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

namespace Mageplaza\UnitPrice\Test\Unit\Setup\Patch\Data;

use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Mageplaza\UnitPrice\Setup\Patch\Data\AddUnitAttributes;
use PHPUnit\Framework\TestCase;

class AddUnitAttributesTest extends TestCase
{
    /**
     * @var EavSetup|\PHPUnit\Framework\MockObject\MockObject
     */
    private $eavSetup;

    /**
     * @var AddUnitAttributes
     */
    private $patch;

    protected function setUp(): void
    {
        $this->eavSetup = $this->createMock(EavSetup::class);
        $factory = $this->createMock(EavSetupFactory::class);
        $factory->method('create')->willReturn($this->eavSetup);
        $setup = $this->createMock(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($this->createMock(AdapterInterface::class));
        $this->patch = new AddUnitAttributes($setup, $factory);
    }

    public function testDefinitions()
    {
        $defs = $this->patch->getAttributeDefinitions();

        $this->assertSame(['mp_unit_qty', 'mp_unit_type', 'mp_unit_enabled'], array_keys($defs));
        foreach ($defs as $def) {
            $this->assertSame(1, $def['global']);
            $this->assertSame('simple', $def['apply_to']);
            $this->assertSame(1, $def['user_defined']);
            $this->assertSame(1, $def['used_in_product_listing']);
            $this->assertSame(0, $def['visible_on_front']);
            $this->assertSame(0, $def['filterable']);
            $this->assertSame(0, $def['searchable']);
            $this->assertSame(0, $def['required']);
            $this->assertSame('Unit Price', $def['group']);
            $this->assertNotEmpty($def['note']);
        }
        $this->assertSame('decimal', $defs['mp_unit_qty']['type']);
        $this->assertSame('int', $defs['mp_unit_type']['type']);
        $this->assertSame('boolean', $defs['mp_unit_enabled']['input']);
        $this->assertSame('1', $defs['mp_unit_enabled']['default']);
    }

    public function testApplyAddsAttributesToEverySet()
    {
        $this->eavSetup->method('getEntityTypeId')->willReturn(4);
        $this->eavSetup->method('getAllAttributeSetIds')->willReturn([4, 9]);
        $this->eavSetup->method('getAttributeGroupId')->willReturn(33);
        $this->eavSetup->expects($this->never())->method('removeAttribute');
        $this->eavSetup->expects($this->exactly(3))->method('addAttribute');
        $this->eavSetup->expects($this->exactly(2))->method('addAttributeGroup');
        $this->eavSetup->expects($this->exactly(6))->method('addAttributeToGroup');

        $this->assertSame($this->patch, $this->patch->apply());
    }

    public function testRevertRemovesAttributes()
    {
        $this->eavSetup->expects($this->exactly(3))->method('removeAttribute');
        $this->patch->revert();
    }

    public function testDependencies()
    {
        $this->assertSame([], AddUnitAttributes::getDependencies());
        $this->assertSame([], $this->patch->getAliases());
    }

    public function testQtyNoteMatchesMockup()
    {
        $defs = $this->patch->getAttributeDefinitions();
        $this->assertSame('Example: enter 500 and select g.', $defs['mp_unit_qty']['note']);
    }
}
