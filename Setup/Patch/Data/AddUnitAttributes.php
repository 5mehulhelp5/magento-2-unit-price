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

namespace Mageplaza\UnitPrice\Setup\Patch\Data;

use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute\Source\Boolean;
use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute as EavAttribute;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Mageplaza\UnitPrice\Helper\Data;
use Mageplaza\UnitPrice\Model\Attribute\Backend\UnitQty;
use Mageplaza\UnitPrice\Model\Attribute\Source\UnitType;

class AddUnitAttributes implements DataPatchInterface, PatchRevertableInterface
{
    public const GROUP_NAME       = 'Unit Price';
    public const GROUP_SORT_ORDER = 100;

    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    /**
     * @var EavSetupFactory
     */
    private $eavSetupFactory;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param EavSetupFactory $eavSetupFactory
     */
    public function __construct(ModuleDataSetupInterface $moduleDataSetup, EavSetupFactory $eavSetupFactory)
    {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->eavSetupFactory = $eavSetupFactory;
    }

    /**
     * @return array
     */
    public function getAttributeDefinitions()
    {
        $common = [
            'global'                  => EavAttribute::SCOPE_GLOBAL,
            'user_defined'            => 1,
            'used_in_product_listing' => 1,
            'visible_on_front'        => 0,
            'filterable'              => 0,
            'searchable'              => 0,
            'comparable'              => 0,
            'visible'                 => 1,
            'required'                => 0,
            'apply_to'                => 'simple',
            'group'                   => self::GROUP_NAME,
            'sort_order'              => 0,
        ];

        return [
            Data::ATTR_QTY => array_merge($common, [
                'type'    => 'decimal',
                'input'   => 'text',
                'label'   => 'Net Content',
                'backend' => UnitQty::class,
                'note'    => 'Example: enter 500 and select g.',
                'sort_order' => 10,
            ]),
            Data::ATTR_TYPE => array_merge($common, [
                'type'    => 'int',
                'input'   => 'select',
                'label'   => 'Unit of Measure',
                'source'  => UnitType::class,
                'note'    => 'Example: g. Fill in together with Net Content.',
                'sort_order' => 20,
            ]),
            Data::ATTR_ENABLED => array_merge($common, [
                'type'    => 'int',
                'input'   => 'boolean',
                'label'   => 'Show Unit Price',
                'source'  => Boolean::class,
                'default' => '1',
                'note'    => 'Set No for products exempt from unit pricing',
                'sort_order' => 30,
            ]),
        ];
    }

    /**
     * @inheritdoc
     */
    public function apply()
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        /** @var EavSetup $eavSetup */
        $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);

        foreach ($this->getAttributeDefinitions() as $code => $definition) {
            $eavSetup->addAttribute(Product::ENTITY, $code, $definition);
        }

        $entityTypeId = $eavSetup->getEntityTypeId(Product::ENTITY);
        foreach ($eavSetup->getAllAttributeSetIds($entityTypeId) as $setId) {
            $eavSetup->addAttributeGroup($entityTypeId, $setId, self::GROUP_NAME, self::GROUP_SORT_ORDER);
            $groupId = $eavSetup->getAttributeGroupId($entityTypeId, $setId, self::GROUP_NAME);
            foreach (array_keys($this->getAttributeDefinitions()) as $sort => $code) {
                $eavSetup->addAttributeToGroup($entityTypeId, $setId, $groupId, $code, ($sort + 1) * 10);
            }
        }

        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function revert()
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        /** @var EavSetup $eavSetup */
        $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);
        foreach (array_keys($this->getAttributeDefinitions()) as $code) {
            $eavSetup->removeAttribute(Product::ENTITY, $code);
        }

        $this->moduleDataSetup->getConnection()->endSetup();
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases()
    {
        return [];
    }
}
