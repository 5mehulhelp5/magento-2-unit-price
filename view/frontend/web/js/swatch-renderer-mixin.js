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

define([
    'jquery',
    'underscore'
], function ($, _) {
    'use strict';

    return function (swatchRenderer) {
        $.widget('mage.SwatchRenderer', swatchRenderer, {

            /**
             * @inheritdoc
             */
            _UpdatePrice: function () {
                this._super();

                try {
                    this._mpUpdateUnitPrice();
                } catch (e) {
                    // The unit price must never break the product page or the listing.
                }
            },

            /**
             * Replace the content of the unit price element of this product only.
             *
             * @private
             */
            _mpUpdateUnitPrice: function () {
                var config = this.options.jsonConfig,
                    texts = config && config.mpUnitPrice,
                    scope,
                    target,
                    childId,
                    text;

                if (!texts) {
                    return;
                }

                scope = this.element.closest(this.options.selectorProduct);
                scope = scope.length ? scope : $(document);
                target = scope.find('[data-role="mp-unit-price"][data-product-id="' + config.productId + '"]');

                if (!target.length) {
                    return;
                }

                childId = this.getProductId();

                if (!childId && typeof this._getAllowedProductWithMinPrice === 'function') {
                    childId = this._getAllowedProductWithMinPrice(this._CalcProducts());

                    if (_.isEmpty(childId)) {
                        childId = undefined;
                    }
                }

                text = childId ?
                    (Object.prototype.hasOwnProperty.call(texts, childId) ? texts[childId] : '') : texts['default'];

                target.html(text || '');
            }
        });

        return $.mage.SwatchRenderer;
    };
});
