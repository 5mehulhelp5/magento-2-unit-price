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

    return function (configurable) {
        $.widget('mage.configurable', configurable, {

            /**
             * @inheritdoc
             */
            _reloadPrice: function () {
                this._super();

                try {
                    this._mpUpdateUnitPrice();
                } catch (e) {
                    // The unit price must never break the product page.
                }
            },

            /**
             * @returns {String|undefined}
             * @private
             */
            _mpPartialChild: function () {
                var allowed,
                    child;

                _.each(_.toArray(this.options.settings), function (element) {
                    var selected = element.options && element.value ? element.options[element.selectedIndex] : null,
                        config = selected && selected.config;

                    if (config && config.allowedProducts && config.allowedProducts.length) {
                        allowed = config.allowedProducts;
                    }
                });

                if (!allowed) {
                    return undefined;
                }

                child = allowed.length === 1 || typeof this._getAllowedProductWithMinPrice !== 'function' ?
                    allowed[0] : this._getAllowedProductWithMinPrice(allowed);

                return _.isEmpty(child) ? undefined : child;
            },

            /**
             * @private
             */
            _mpUpdateUnitPrice: function () {
                var config = this.options.spConfig,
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

                childId = _.every(this.options.settings, function (element) {
                    return !!element.value;
                }) ? this.simpleProduct : this._mpPartialChild();
                text = childId ? (_.has(texts, childId) ? texts[childId] : '') : texts['default'];

                target.html(text || '');
            }
        });

        return $.mage.configurable;
    };
});
