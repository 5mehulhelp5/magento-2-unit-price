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

namespace Mageplaza\UnitPrice\Plugin\ConfigurableProduct\Block\Product\View\Type;

use Magento\ConfigurableProduct\Block\Product\View\Type\Configurable as Subject;
use Magento\Framework\Escaper;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\StoreManagerInterface;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Model\Calculator;
use Mageplaza\UnitPrice\Model\ChildResolver;
use Mageplaza\UnitPrice\Model\Formatter;
use Mageplaza\UnitPrice\Model\Unit;
use Psr\Log\LoggerInterface;

class Configurable
{
    /**
     * @param Data $helper
     * @param Calculator $calculator
     * @param Formatter $formatter
     * @param ChildResolver $childResolver
     * @param Json $json
     * @param Escaper $escaper
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        private Data $helper,
        private Calculator $calculator,
        private Formatter $formatter,
        private ChildResolver $childResolver,
        private Json $json,
        private Escaper $escaper,
        private StoreManagerInterface $storeManager,
        private LoggerInterface $logger
    ) {
    }

    /**
     * @param Subject $subject
     * @param string $result
     * @return string
     */
    public function afterGetJsonConfig(Subject $subject, $result)
    {
        try {
            $storeId = (int) $this->storeManager->getStore()->getId();
            if (!$this->helper->isEnabled($storeId)) {
                return $result;
            }
            $config = $this->json->unserialize($result);
            if (!is_array($config)) {
                return $result;
            }
            $product = $subject->getProduct();
            $this->childResolver->preload([(int) $product->getId()], $storeId);

            $texts = [];
            foreach ($subject->getAllowProducts() as $child) {
                $this->fillUnitData($child);
                $texts[(string) $child->getId()] = $this->getText(
                    $this->calculator->calculateForProduct($child, $storeId),
                    $storeId
                );
            }
            $texts['default'] = $this->getText($this->calculator->calculateForProduct($product, $storeId), $storeId);
            $config['mpUnitPrice'] = $texts;

            return $this->json->serialize($config);
        } catch (\Throwable $e) {
            $this->logger->debug('Unit price configurable json failed: ' . $e->getMessage());

            return $result;
        }
    }

    /**
     * @param \Mageplaza\UnitPrice\Model\Data\UnitPriceResult|null $result
     * @param int $storeId
     * @return string
     */
    private function getText($result, $storeId)
    {
        if ($result === null) {
            return '';
        }

        return $this->escaper->escapeHtml($this->formatter->format($result, $storeId));
    }

    /**
     * @param \Magento\Catalog\Model\Product $child
     * @return void
     */
    private function fillUnitData($child)
    {
        $data = $this->childResolver->getChildUnitData($child->getId());
        if ($data === null) {
            $child->setData(Data::ATTR_QTY, null);
            $child->setData(Data::ATTR_TYPE, null);
            $child->setData(Data::ATTR_ENABLED, null);

            return;
        }
        $optionId = $data['code'] === null ? false : array_search($data['code'], Unit::OPTIONS, true);
        $child->setData(Data::ATTR_QTY, $data['qty']);
        $child->setData(Data::ATTR_TYPE, $optionId === false ? null : $optionId);
        $child->setData(Data::ATTR_ENABLED, $data['enabled'] ? 1 : 0);
    }
}
