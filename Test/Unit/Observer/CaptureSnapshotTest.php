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

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Mageplaza\UnitPrice\Model\OrderSnapshot;
use Mageplaza\UnitPrice\Observer\CaptureSnapshot;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CaptureSnapshotTest extends TestCase
{
    public function testExecuteCallsCapture()
    {
        $snapshot = $this->createMock(OrderSnapshot::class);
        $observer = new Observer(['event' => new Event(['order' => 'O', 'quote' => 'Q'])]);
        $snapshot->expects($this->once())->method('capture')->with('Q', 'O');

        (new CaptureSnapshot($snapshot, $this->createMock(LoggerInterface::class)))->execute($observer);
    }

    public function testExecuteSkipsWithoutQuote()
    {
        $snapshot = $this->createMock(OrderSnapshot::class);
        $observer = new Observer(['event' => new Event(['order' => 'O'])]);
        $snapshot->expects($this->never())->method('capture');

        (new CaptureSnapshot($snapshot, $this->createMock(LoggerInterface::class)))->execute($observer);
    }

    public function testExecuteSwallowsErrors()
    {
        $snapshot = $this->createMock(OrderSnapshot::class);
        $snapshot->method('capture')->willThrowException(new \RuntimeException('boom'));
        $observer = new Observer(['event' => new Event(['order' => 'O', 'quote' => 'Q'])]);

        (new CaptureSnapshot($snapshot, $this->createMock(LoggerInterface::class)))->execute($observer);
        $this->addToAssertionCount(1);
    }
}
