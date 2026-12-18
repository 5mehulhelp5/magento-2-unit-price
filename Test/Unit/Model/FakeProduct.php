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

namespace Mageplaza\UnitPrice\Test\Unit\Model;

use Magento\Framework\DataObject;

class FakeProduct extends DataObject
{
    /**
     * @var mixed
     */
    public $priceInfo;

    /**
     * @var array code => value
     */
    public $customOptions = [];

    /**
     * @var FakeOption[]
     */
    public $options = [];

    /**
     * @var mixed
     */
    public $priceModel;

    /**
     * @var int
     */
    public $typeInstanceCalls = 0;

    /**
     * @return mixed
     */
    public function getPriceModel()
    {
        return $this->priceModel;
    }

    /**
     * @return mixed
     */
    public function getTypeInstance()
    {
        $this->typeInstanceCalls++;

        return new class {
            /**
             * @return array
             */
            public function getOptionsIds()
            {
                return [];
            }
        };
    }

    /**
     * @return mixed
     */
    public function getPriceInfo()
    {
        return $this->priceInfo;
    }

    /**
     * @param string $code
     * @return DataObject|null
     */
    public function getCustomOption($code)
    {
        return isset($this->customOptions[$code]) ? new DataObject(['value' => $this->customOptions[$code]]) : null;
    }

    /**
     * @param int|string $id
     * @return FakeOption|null
     */
    public function getOptionById($id)
    {
        return $this->options[$id] ?? null;
    }
}
