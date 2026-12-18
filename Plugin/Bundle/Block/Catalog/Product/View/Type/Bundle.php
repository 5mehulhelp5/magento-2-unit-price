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

namespace Mageplaza\UnitPrice\Plugin\Bundle\Block\Catalog\Product\View\Type;

use Magento\Bundle\Block\Catalog\Product\View\Type\Bundle as Subject;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Tax\Model\Config as TaxConfig;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Model\Data\UnitPriceResult;
use Mageplaza\UnitPrice\Model\ReferenceUnitResolver;
use Mageplaza\UnitPrice\Model\Unit;
use Psr\Log\LoggerInterface;

class Bundle
{
    private const TYPE_SIMPLE = 'simple';

    /**
     * @var array
     */
    private $dataCache = [];

    /**
     * @param Data $helper
     * @param Unit $unit
     * @param ReferenceUnitResolver $referenceResolver
     * @param TaxConfig $taxConfig
     * @param ProductResource $productResource
     * @param Json $json
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        private Data $helper,
        private Unit $unit,
        private ReferenceUnitResolver $referenceResolver,
        private TaxConfig $taxConfig,
        private ProductResource $productResource,
        private Json $json,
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
            $key = (int) $subject->getProduct()->getId() . '_' . $storeId;
            if (!array_key_exists($key, $this->dataCache)) {
                $this->dataCache[$key] = $this->buildData($subject, $storeId);
            }
            $data = $this->dataCache[$key];
            if ($data === null) {
                return $result;
            }
            $config['mpUnitPrice'] = $data;

            return $this->json->serialize($config);
        } catch (\Throwable $e) {
            $this->logger->debug(
                'Mageplaza_UnitPrice Bundle::afterGetJsonConfig: ' . $e->getMessage(),
                ['exception' => $e]
            );

            return $result;
        }
    }

    /**
     * @param Subject $subject
     * @param int $storeId
     * @return array|null
     */
    private function buildData(Subject $subject, $storeId)
    {
        $rows = [];
        $required = [];
        $group = null;
        $defaultGroup = null;
        foreach ($subject->getOptions() as $option) {
            if ($option->getRequired()) {
                $required[] = (int) $option->getId();
            }
            foreach ((array) $option->getSelections() as $selection) {
                $unitData = $this->getSelectionData($selection);
                // jsonConfig keys selections by selection id (not product id), as config.selected does.
                $rows[(int) $selection->getSelectionId()] = $unitData;
                if ($unitData === null) {
                    continue;
                }
                $group = $group ?? $this->unit->getGroup($unitData['code']);
                if ($selection->getIsDefault()) {
                    $defaultGroup = $defaultGroup ?? $this->unit->getGroup($unitData['code']);
                }
            }
        }
        $group = $defaultGroup ?? $group;
        if ($group === null) {
            return null;
        }
        $ref = $this->referenceResolver->resolve($group, $storeId);
        $factors = [];
        foreach ($rows as $selectionId => $unitData) {
            $netInRef = $unitData === null
                ? null : $this->unit->convert($unitData['qty'], $unitData['code'], $ref['code']);
            $factors[$selectionId] = $netInRef === null ? null : $netInRef / $ref['qty'];
        }

        return [
            'refQty' => $this->formatQty($ref['qty']),
            'refUnitLabel' => $this->unit->getLabel($ref['code']),
            'group' => $group,
            'taxMode' => $this->getTaxMode($storeId),
            'pattern' => (string) __('%1 / %2 %3'),
            'patternBoth' => (string) __('%1 / %2 %3 (Excl. Tax: %4)'),
            'required' => $required,
            'selections' => (object) $factors,
        ];
    }

    /**
     * @param Product $selection
     * @return array|null ['qty' => float, 'code' => string]
     */
    private function getSelectionData($selection)
    {
        if ($selection->getTypeId() !== self::TYPE_SIMPLE) {
            return null;
        }
        if (!$selection->hasData(Data::ATTR_QTY)) {
            $raw = $this->productResource->getAttributeRawValue(
                $selection->getId(),
                [Data::ATTR_QTY, Data::ATTR_TYPE, Data::ATTR_ENABLED],
                (int) $selection->getStoreId()
            );
            $raw = is_array($raw) ? $raw : [];
            foreach ([Data::ATTR_QTY, Data::ATTR_TYPE, Data::ATTR_ENABLED] as $code) {
                $selection->setData($code, $raw[$code] ?? null);
            }
        }
        $enabled = $selection->getData(Data::ATTR_ENABLED);
        if ($enabled !== null && $enabled !== '' && (int) $enabled === 0) {
            return null;
        }
        $qty = $selection->getData(Data::ATTR_QTY);
        $typeId = $selection->getData(Data::ATTR_TYPE);
        if ($qty === null || $qty === '' || !is_numeric($qty) || (float) $qty <= 0
            || $typeId === null || $typeId === ''
        ) {
            return null;
        }
        $code = $this->unit->getCodeByOptionId($typeId);

        return $code === null ? null : ['qty' => (float) $qty, 'code' => $code];
    }

    /**
     * @param int $storeId
     * @return string
     */
    private function getTaxMode($storeId)
    {
        $type = (int) $this->taxConfig->getPriceDisplayType($storeId);
        if ($type === TaxConfig::DISPLAY_TYPE_EXCLUDING_TAX) {
            return UnitPriceResult::TAX_EXCL;
        }

        return $type === TaxConfig::DISPLAY_TYPE_BOTH ? UnitPriceResult::TAX_BOTH : UnitPriceResult::TAX_INCL;
    }

    /**
     * @param float $qty
     * @return string
     */
    private function formatQty($qty)
    {
        return rtrim(rtrim(number_format($qty, 4, '.', ''), '0'), '.');
    }
}
