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

var config = {
    config: {
        mixins: {
            'Magento_ConfigurableProduct/js/configurable': {
                'Mageplaza_UnitPrice/js/configurable-mixin': true
            },
            'Magento_Swatches/js/swatch-renderer': {
                'Mageplaza_UnitPrice/js/swatch-renderer-mixin': true
            },
            'Magento_Bundle/js/price-bundle': {
                'Mageplaza_UnitPrice/js/price-bundle-mixin': true
            }
        }
    }
};
