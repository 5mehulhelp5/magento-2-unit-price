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

namespace Mageplaza\UnitPrice\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mageplaza\UnitPrice\Model\ChildResolver;
use Psr\Log\LoggerInterface;

class PreloadListing implements ObserverInterface
{
    private const EVENT_LIST = 'catalog_block_product_list_collection';
    private const TYPE_CONFIGURABLE = 'configurable';

    /**
     * @var \WeakMap|null
     */
    private $pending;

    /**
     * @param ChildResolver $childResolver
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        private ChildResolver $childResolver,
        private StoreManagerInterface $storeManager,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        try {
            $collection = $observer->getEvent()->getData('collection');
            if (!is_object($collection)) {
                return;
            }
            $this->pending = $this->pending ?? new \WeakMap();
            if ($observer->getEvent()->getName() === self::EVENT_LIST) {
                if (!$collection->isLoaded()) {
                    $this->pending[$collection] = true;

                    return;
                }
            } elseif (!isset($this->pending[$collection])) {
                return;
            }
            unset($this->pending[$collection]);
            $this->preload($collection);
        } catch (\Throwable $e) {
            $this->logger->debug(
                'Mageplaza_UnitPrice PreloadListing::execute: ' . $e->getMessage(),
                ['exception' => $e]
            );
        }
    }

    /**
     * @param \Magento\Framework\Data\Collection $collection
     * @return void
     */
    private function preload($collection)
    {
        $ids = [];
        foreach ($collection->getItems() as $product) {
            if ($product->getTypeId() === self::TYPE_CONFIGURABLE) {
                $ids[] = (int) $product->getId();
            }
        }
        if ($ids) {
            $this->childResolver->preload($ids, (int) $this->storeManager->getStore()->getId());
        }
    }
}
