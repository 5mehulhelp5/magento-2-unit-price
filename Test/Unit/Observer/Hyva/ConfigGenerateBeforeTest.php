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

namespace Mageplaza\UnitPrice\Test\Unit\Observer\Hyva;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Mageplaza\UnitPrice\Observer\Hyva\ConfigGenerateBefore;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ConfigGenerateBeforeTest extends TestCase
{
    public function testRegistersModulePathAsTailwindExtension()
    {
        $registrar = $this->createMock(ComponentRegistrarInterface::class);
        $registrar->method('getPath')->with(ComponentRegistrar::MODULE, 'Mageplaza_UnitPrice')
            ->willReturn(BP . '/app/code/Mageplaza/UnitPrice');
        $config = new DataObject(['extensions' => [['src' => 'other']]]);

        (new ConfigGenerateBefore($registrar, $this->createMock(LoggerInterface::class)))
            ->execute(new Observer(['config' => $config]));

        $this->assertSame(
            [['src' => 'other'], ['src' => 'app/code/Mageplaza/UnitPrice']],
            $config->getData('extensions')
        );
    }

    public function testErrorIsLoggedNotThrown()
    {
        $registrar = $this->createMock(ComponentRegistrarInterface::class);
        $registrar->method('getPath')->willThrowException(new \RuntimeException('boom'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('debug');

        (new ConfigGenerateBefore($registrar, $logger))
            ->execute(new Observer(['config' => new DataObject()]));
    }
}
