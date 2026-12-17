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

namespace Mageplaza\UnitPrice\Ui\DataProvider\Product\Form\Modifier;

use Magento\Catalog\Model\Locator\LocatorInterface;
use Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\AbstractModifier;
use Mageplaza\UnitPrice\Helper\Data;

class UnitFields extends AbstractModifier
{
    /**
     * @var LocatorInterface
     */
    private $locator;

    /**
     * @param LocatorInterface $locator
     */
    public function __construct(LocatorInterface $locator)
    {
        $this->locator = $locator;
    }

    /**
     * @inheritdoc
     */
    public function modifyData(array $data)
    {
        $productId = $this->locator->getProduct()->getId();
        if (!$productId || !isset($data[$productId][self::DATA_SOURCE_DEFAULT])) {
            return $data;
        }
        $value = $data[$productId][self::DATA_SOURCE_DEFAULT][Data::ATTR_ENABLED] ?? null;
        if ($value === null || $value === '') {
            $data[$productId][self::DATA_SOURCE_DEFAULT][Data::ATTR_ENABLED] = '1';
        }
        $qty = $data[$productId][self::DATA_SOURCE_DEFAULT][Data::ATTR_QTY] ?? null;
        if (is_numeric($qty) && str_contains((string) $qty, '.')) {
            $data[$productId][self::DATA_SOURCE_DEFAULT][Data::ATTR_QTY] = rtrim(rtrim((string) $qty, '0'), '.');
        }

        return $data;
    }

    /**
     * @inheritdoc
     */
    public function modifyMeta(array $meta)
    {
        return $meta;
    }
}
