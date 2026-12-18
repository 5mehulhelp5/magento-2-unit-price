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

namespace Mageplaza\UnitPrice\Plugin\Adminhtml;

use Magento\Sales\Block\Adminhtml\Items\Renderer\DefaultRenderer;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\ViewModel\UnitPrice;
use Psr\Log\LoggerInterface;

class ItemsCell
{
    /**
     * @param UnitPrice $viewModel
     * @param Data $helper
     * @param LoggerInterface $logger
     */
    public function __construct(
        private UnitPrice $viewModel,
        private Data $helper,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param DefaultRenderer $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml($subject, $result)
    {
        try {
            if (!is_string($result) || !$this->isApplicable($subject, $result)) {
                return $result;
            }
            $position = $this->getPosition($result);
            $item = $subject->getItem();
            $html = $this->viewModel->getOrderItemHtml($item && is_callable([$item, 'getOrderItem'])
                ? $item->getOrderItem()
                : null);

            return substr_replace($result, '<td class="col-mp-unit-price">' . $html . '</td>', $position, 0);
        } catch (\Throwable $e) {
            $this->logger->debug(
                'Mageplaza_UnitPrice Plugin ItemsCell::afterToHtml: ' . $e->getMessage(),
                ['exception' => $e]
            );

            return $result;
        }
    }

    /**
     * @param string $result
     * @return int
     */
    private function getPosition($result)
    {
        $trimmed = rtrim($result);

        return strtolower(substr($trimmed, -5)) === '</tr>' ? (int) strripos($trimmed, '</tr>') : strlen($trimmed);
    }

    /**
     * Same enable rule as the header.
     *
     * @param DefaultRenderer $subject
     * @param string $result
     * @return bool
     */
    private function isApplicable($subject, $result)
    {
        if ($subject instanceof \Magento\Bundle\Block\Adminhtml\Sales\Order\Items\Renderer) {
            return false;
        }
        $parent = $subject->getParentBlock();
        $isItemsParent = false;
        foreach (ItemsHeader::PARENT_BLOCKS as $class) {
            if ($parent instanceof $class) {
                $isItemsParent = true;
                break;
            }
        }
        if (!$isItemsParent || !preg_match('~(</tr>|</td>)\s*$~i', $result)) {
            return false;
        }
        $order = $parent->getOrder();

        return $order && $this->helper->isEnabled($order->getStoreId());
    }
}
