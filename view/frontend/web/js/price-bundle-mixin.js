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
    'underscore',
    'priceUtils'
], function ($, _, priceUtils) {
    'use strict';

    var BUNDLE_HASH_PREFIX = 'bundle-option-',
        formatPrice = priceUtils.formatPriceLocale || priceUtils.formatPrice;

    /**
     * @param {Object|undefined} price
     * @returns {Number}
     */
    function amountOf(price) {
        if (!price) {
            return 0;
        }

        return (+price.amount || 0) + _.reduce(price.adjustments, function (memo, value) {
            return memo + (+value || 0);
        }, 0);
    }

    /**
     * @param {Object} priceBoxWidget
     * @param {String} code finalPrice or basePrice
     * @returns {Number}
     */
    function bundlePrice(priceBoxWidget, code) {
        var total = amountOf((priceBoxWidget.options.prices || {})[code]);

        _.each(priceBoxWidget.cache.additionalPriceObject || {}, function (additional, hash) {
            if (hash.indexOf(BUNDLE_HASH_PREFIX) === 0 && additional) {
                total += amountOf(additional[code]);
            }
        });

        return total;
    }

    /**
     * @param {Number} value
     * @returns {Number}
     */
    function round(value) {
        return Math.round((value + Number.EPSILON) * 100) / 100;
    }

    return function (priceBundle) {
        $.widget('mage.priceBundle', priceBundle, {

            /**
             * @inheritdoc
             */
            _init: function () {
                this._super();
                this._mpReady = true;
                this._mpUpdateUnitPrice();
            },

            /**
             * @inheritdoc
             */
            _updatePriceBox: function () {
                var result = this._super(),
                    priceBox;

                try {
                    if (!this._mpBound) {
                        this._mpBound = true;
                        priceBox = $(this.options.priceBoxSelector, this.element);
                        priceBox.on('priceUpdated.mpUnitPrice', this._mpUpdateUnitPrice.bind(this));
                    }
                } catch (e) {
                    console.error('Mageplaza_UnitPrice:', e);
                }

                return result;
            },

            /**
             * @private
             */
            _mpUpdateUnitPrice: function () {
                var config = this.options.optionConfig,
                    data = config && config.mpUnitPrice,
                    scope,
                    target;

                if (!data || !this._mpReady) {
                    return;
                }

                try {
                    scope = this.element.closest('.product-info-main');
                    scope = scope.length ? scope : $(document);
                    target = scope.find('[data-role="mp-unit-price"][data-product-id="' + config.bundleId + '"]');

                    if (target.length) {
                        target.text(this._mpBuildText(config, data));
                    }
                } catch (e) {
                    console.error('Mageplaza_UnitPrice:', e);
                }
            },

            /**
             * @param {Object} config
             * @param {Object} data
             * @returns {String} empty when the unit price cannot be shown
             * @private
             */
            _mpBuildText: function (config, data) {
                var sumFactor = this._mpSumFactor(config, data),
                    priceBox = $(this.options.priceBoxSelector, this.element).data('magePriceBox'),
                    refQty = parseFloat(data.refQty),
                    main,
                    excl,
                    format,
                    values;

                if (!sumFactor || !priceBox) {
                    return '';
                }

                if (data.group === 'piece' && Math.abs(sumFactor * refQty - 1) < 1e-9) {
                    return '';
                }

                main = bundlePrice(priceBox, data.taxMode === 'excl' ? 'basePrice' : 'finalPrice');

                if (main <= 0) {
                    return '';
                }

                format = config.priceFormat || priceBox.options.priceConfig && priceBox.options.priceConfig.priceFormat;
                values = [round(main / sumFactor)];

                if (data.taxMode === 'both') {
                    excl = bundlePrice(priceBox, 'basePrice');
                    values.push(round(excl / sumFactor));
                }

                return (data.taxMode === 'both' ? data.patternBoth : data.pattern).replace(/%(\d)/g, function (m, n) {
                    var map = [
                        formatPrice(values[0], format),
                        data.refQty,
                        data.refUnitLabel,
                        values.length > 1 ? formatPrice(values[1], format) : ''
                    ];

                    return map[+n - 1] === undefined ? m : map[+n - 1];
                });
            },

            /**
             * @param {Object} config
             * @param {Object} data
             * @returns {Number}
             * @private
             */
            _mpSumFactor: function (config, data) {
                var sum = 0,
                    selected = config.selected || {},
                    complete = true,
                    any = false;

                _.each(data.required || [], function (optionId) {
                    if (!_.some(selected[optionId], Boolean)) {
                        complete = false;
                    }
                });

                if (!complete) {
                    return 0;
                }

                _.each(selected, function (selectionIds, optionId) {
                    _.each(_.compact(selectionIds), function (selectionId) {
                        var selection = config.options[optionId] && config.options[optionId].selections[selectionId],
                            factor = data.selections[selectionId];

                        any = true;

                        if (!selection || factor === null || factor === undefined) {
                            complete = false;

                            return;
                        }
                        sum += factor * (parseFloat(selection.qty) || 0);
                    });
                });

                return complete && any ? sum : 0;
            }
        });

        return $.mage.priceBundle;
    };
});
