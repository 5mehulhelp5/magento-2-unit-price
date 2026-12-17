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

use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Mageplaza\UnitPrice\Observer\MarkUnitDataLoaded;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class MarkUnitDataLoadedTest extends TestCase
{
    /**
     * @param mixed $collection
     * @return Observer
     */
    private function observer($collection): Observer
    {
        return new Observer(['event' => new Event(['collection' => $collection])]);
    }

    /**
     * @param bool $added
     * @param array $items
     * @return Collection
     */
    private function collection(bool $added, array $items): Collection
    {
        $collection = $this->createMock(Collection::class);
        $collection->method('isAttributeAdded')->willReturn($added);
        $collection->method('getItems')->willReturn($items);

        return $collection;
    }

    public function testMarksMissingKeysAsNull(): void
    {
        $empty = new DataObject(['entity_id' => 1]);
        $filled = new DataObject(['entity_id' => 2, 'mp_unit_qty' => '500', 'mp_unit_type' => '1']);
        (new MarkUnitDataLoaded($this->createMock(LoggerInterface::class)))
            ->execute($this->observer($this->collection(true, [$empty, $filled])));

        $this->assertTrue($empty->hasData('mp_unit_qty'));
        $this->assertNull($empty->getData('mp_unit_qty'));
        $this->assertTrue($empty->hasData('mp_unit_enabled'));
        $this->assertSame('500', $filled->getData('mp_unit_qty'));
        $this->assertTrue($filled->hasData('mp_unit_enabled'));
    }

    public function testDoesNothingWhenAttributesNotSelected(): void
    {
        $product = new DataObject(['entity_id' => 1]);
        (new MarkUnitDataLoaded($this->createMock(LoggerInterface::class)))
            ->execute($this->observer($this->collection(false, [$product])));

        $this->assertFalse($product->hasData('mp_unit_qty'));
    }

    public function testNeverThrows(): void
    {
        $collection = $this->createMock(Collection::class);
        $collection->method('isAttributeAdded')->willThrowException(new \RuntimeException('x'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('debug');
        (new MarkUnitDataLoaded($logger))->execute($this->observer($collection));
    }
}
