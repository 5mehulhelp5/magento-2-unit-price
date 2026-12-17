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

namespace Mageplaza\UnitPrice\Helper;

use Mageplaza\Core\Helper\AbstractData;

class Data extends AbstractData
{
    public const CONFIG_MODULE_PATH = 'mp_unit_price';

    public const ATTR_QTY     = 'mp_unit_qty';
    public const ATTR_TYPE    = 'mp_unit_type';
    public const ATTR_ENABLED = 'mp_unit_enabled';

    public const GROUP_WEIGHT = 'weight';
    public const GROUP_VOLUME = 'volume';
    public const GROUP_LENGTH = 'length';
    public const GROUP_AREA   = 'area';
    public const GROUP_PIECE  = 'piece';

    /**
     * @param string $group
     * @param int|null $storeId
     *
     * @return string
     */
    public function getReferenceOverride($group, $storeId = null)
    {
        return (string) $this->getModuleConfig('reference/' . $group, $storeId);
    }
}
