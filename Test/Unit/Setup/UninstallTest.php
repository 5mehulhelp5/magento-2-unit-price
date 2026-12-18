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

namespace Mageplaza\UnitPrice\Test\Unit\Setup;

use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Mageplaza\UnitPrice\Setup\Uninstall;
use PHPUnit\Framework\TestCase;

class UninstallTest extends TestCase
{
    public function testConfigDeleteEscapesUnderscores(): void
    {
        $eavSetup = $this->createMock(EavSetup::class);
        $eavSetup->expects($this->exactly(3))->method('removeAttribute');
        $factory = $this->createMock(EavSetupFactory::class);
        $factory->method('create')->willReturn($eavSetup);
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->once())
            ->method('delete')
            ->with('core_config_data', ['path LIKE ?' => 'mp\_unit\_price/%']);
        $setup = $this->createMock(SchemaSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);

        (new Uninstall($factory, $this->createMock(ModuleDataSetupInterface::class)))
            ->uninstall($setup, $this->createMock(ModuleContextInterface::class));
    }

    public function testAttributesRemovedBeforeForeignKeyChecksAreDisabled(): void
    {
        $calls = [];
        $eavSetup = $this->createMock(EavSetup::class);
        $eavSetup->method('removeAttribute')->willReturnCallback(function () use (&$calls, $eavSetup) {
            $calls[] = 'removeAttribute';

            return $eavSetup;
        });
        $factory = $this->createMock(EavSetupFactory::class);
        $factory->method('create')->willReturn($eavSetup);
        $setup = $this->createMock(SchemaSetupInterface::class);
        $setup->method('getConnection')->willReturn($this->createMock(AdapterInterface::class));
        $setup->method('getTable')->willReturnArgument(0);
        $setup->method('startSetup')->willReturnCallback(function () use (&$calls, $setup) {
            $calls[] = 'startSetup';

            return $setup;
        });

        (new Uninstall($factory, $this->createMock(ModuleDataSetupInterface::class)))
            ->uninstall($setup, $this->createMock(ModuleContextInterface::class));

        $this->assertSame(['removeAttribute', 'removeAttribute', 'removeAttribute', 'startSetup'], $calls);
    }
}
