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

namespace Mageplaza\UnitPrice\Test\Unit\Observer;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mageplaza\UnitPrice\Model\ChildResolver;
use Mageplaza\UnitPrice\Observer\PreloadListing;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class PreloadListingTest extends TestCase
{
    private const LIST_EVENT = 'catalog_block_product_list_collection';
    private const LOAD_EVENT = 'catalog_product_collection_load_after';

    /**
     * @var ChildResolver|MockObject
     */
    private $resolver;

    /**
     * @var PreloadListing
     */
    private $observer;

    protected function setUp(): void
    {
        $this->resolver = $this->createMock(ChildResolver::class);
        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(3);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $this->observer = new PreloadListing(
            $this->resolver,
            $storeManager,
            $this->createMock(LoggerInterface::class)
        );
    }

    /**
     * @param string $name
     * @param mixed $collection
     * @return Observer
     */
    private function event($name, $collection)
    {
        return new Observer(['event' => new Event(['name' => $name, 'collection' => $collection])]);
    }

    /**
     * @param bool $loaded
     * @return Collection|MockObject
     */
    private function collection($loaded)
    {
        $items = [];
        foreach ([['configurable', 5], ['simple', 6], ['configurable', 7]] as [$type, $id]) {
            $product = $this->createMock(Product::class);
            $product->method('getTypeId')->willReturn($type);
            $product->method('getId')->willReturn($id);
            $items[] = $product;
        }
        $collection = $this->createMock(Collection::class);
        $collection->method('isLoaded')->willReturn($loaded);
        $collection->method('getItems')->willReturn($items);
        $collection->expects($this->never())->method('getAllIds');

        return $collection;
    }

    public function testUnloadedCollectionIsPreloadedAfterLoad(): void
    {
        $collection = $this->collection(false);
        $this->resolver->expects($this->once())->method('preload')->with([5, 7], 3);

        $this->observer->execute($this->event(self::LIST_EVENT, $collection));
        $this->observer->execute($this->event(self::LOAD_EVENT, $collection));
        $this->observer->execute($this->event(self::LOAD_EVENT, $collection));
    }

    public function testLoadedCollectionIsPreloadedImmediately(): void
    {
        $this->resolver->expects($this->once())->method('preload')->with([5, 7], 3);

        $this->observer->execute($this->event(self::LIST_EVENT, $this->collection(true)));
    }

    public function testOtherCollectionsAreIgnored(): void
    {
        $this->resolver->expects($this->never())->method('preload');

        $this->observer->execute($this->event(self::LIST_EVENT, $this->collection(false)));
        $this->observer->execute($this->event(self::LOAD_EVENT, $this->collection(true)));
    }

    public function testNoConfigurableNoQuery(): void
    {
        $product = $this->createMock(Product::class);
        $product->method('getTypeId')->willReturn('simple');
        $collection = $this->createMock(Collection::class);
        $collection->method('isLoaded')->willReturn(true);
        $collection->method('getItems')->willReturn([$product]);
        $this->resolver->expects($this->never())->method('preload');

        $this->observer->execute($this->event(self::LIST_EVENT, $collection));
    }

    public function testNonObjectCollectionAndErrorsAreSwallowed(): void
    {
        $this->resolver->expects($this->never())->method('preload');
        $this->observer->execute($this->event(self::LIST_EVENT, null));

        $resolver = $this->createMock(ChildResolver::class);
        $resolver->method('preload')->willThrowException(new \RuntimeException('x'));
        $store = $this->createMock(StoreInterface::class);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);
        $observer = new PreloadListing($resolver, $storeManager, $this->createMock(LoggerInterface::class));
        $observer->execute($this->event(self::LIST_EVENT, $this->collection(true)));
        $this->addToAssertionCount(1);
    }
}
