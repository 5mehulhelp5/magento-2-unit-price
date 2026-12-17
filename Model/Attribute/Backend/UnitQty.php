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

namespace Mageplaza\UnitPrice\Model\Attribute\Backend;

use Magento\Eav\Model\Entity\Attribute\Backend\AbstractBackend;
use Magento\Framework\Exception\LocalizedException;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Model\Unit;

class UnitQty extends AbstractBackend
{
    private const MAX_DECIMALS = 4;
    private const LIMIT        = 1000000;

    /**
     * @param \Magento\Framework\DataObject $object
     * @return bool
     * @throws LocalizedException
     */
    public function validate($object)
    {
        $qty  = $object->getData($this->getAttribute()->getAttributeCode());
        $type = $object->getData(Data::ATTR_TYPE);

        $qtyEmpty  = $qty === null || $qty === false || trim((string) $qty) === '';
        $typeEmpty = $type === null || $type === false || (string) $type === '';

        if ($qtyEmpty && $typeEmpty) {
            return true;
        }
        if ($qtyEmpty || $typeEmpty) {
            throw new LocalizedException(__('Net Content and Unit of Measure must be filled in together.'));
        }

        $this->validateQty(trim((string) $qty));
        if (!is_scalar($type) || !array_key_exists((int) $type, Unit::OPTIONS) || !ctype_digit((string) $type)) {
            throw new LocalizedException(__('Unit of Measure is not valid.'));
        }

        return true;
    }

    /**
     * @param string $qty
     *
     * @return void
     * @throws LocalizedException
     */
    private function validateQty($qty)
    {
        if (!preg_match('/^\d+(\.\d+)?$/', $qty)) {
            throw new LocalizedException(__('Net Content must be a number greater than 0.'));
        }
        $value = (float) $qty;
        if (!is_finite($value) || $value <= 0) {
            throw new LocalizedException(__('Net Content must be a number greater than 0.'));
        }
        if ($value >= self::LIMIT) {
            throw new LocalizedException(__('Net Content must be less than 1000000.'));
        }
        if (preg_match('/^\d*\.(\d+)$/', $qty, $match) && strlen(rtrim($match[1], '0')) > self::MAX_DECIMALS) {
            throw new LocalizedException(__('Net Content can have at most 4 decimal places.'));
        }
    }
}
