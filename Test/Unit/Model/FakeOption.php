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

class FakeOption extends DataObject
{
    /**
     * @var array
     */
    public $values = [];

    /**
     * @return string
     */
    public function getGroupByType()
    {
        return $this->getData('group');
    }

    /**
     * @param int|string $id
     * @return DataObject|null
     */
    public function getValueById($id)
    {
        if (!isset($this->values[$id])) {
            return null;
        }

        return new class(['p' => $this->values[$id][0], 't' => $this->values[$id][1]]) extends DataObject {
            /**
             * @param bool $flag
             * @return float
             */
            public function getPrice($flag = false)
            {
                return $this->getData('p');
            }

            /**
             * @return string
             */
            public function getPriceType()
            {
                return $this->getData('t');
            }
        };
    }

    /**
     * @return float
     */
    public function getPrice()
    {
        return $this->getData('price');
    }

    /**
     * @return string
     */
    public function getPriceType()
    {
        return $this->getData('price_type');
    }
}
