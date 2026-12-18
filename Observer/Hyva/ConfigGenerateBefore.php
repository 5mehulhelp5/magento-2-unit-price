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

namespace Mageplaza\UnitPrice\Observer\Hyva;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

class ConfigGenerateBefore implements ObserverInterface
{
    /**
     * @var ComponentRegistrarInterface
     */
    private $componentRegistrar;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param ComponentRegistrarInterface $componentRegistrar
     * @param LoggerInterface $logger
     */
    public function __construct(ComponentRegistrarInterface $componentRegistrar, LoggerInterface $logger)
    {
        $this->componentRegistrar = $componentRegistrar;
        $this->logger = $logger;
    }

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        try {
            $config     = $observer->getData('config');
            $path       = $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, 'Mageplaza_UnitPrice');
            $extensions = $config->hasData('extensions') ? $config->getData('extensions') : [];

            $extensions[] = ['src' => substr($path, strlen(BP) + 1)];

            $config->setData('extensions', $extensions);
        } catch (\Throwable $e) {
            $this->logger->debug(
                'Mageplaza_UnitPrice ConfigGenerateBefore::execute: ' . $e->getMessage(),
                ['exception' => $e]
            );
        }
    }
}
