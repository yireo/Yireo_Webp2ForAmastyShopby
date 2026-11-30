<?php declare(strict_types=1);

namespace Yireo\Webp2ForAmastyShopbyTestFixture\Setup;

use Exception;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Yireo\Webp2ForAmastyShopbyTestFixture\Setup\Patch\Data\CreateTestCategoryWithProducts;

/**
 * Indexers are on "Update by Schedule" without a running cron, while the category indexers can not run inside the
 * transaction of a data patch. So the fixture products are indexed here instead.
 */
class RecurringData implements InstallDataInterface
{
    private const INDEXER_IDS = [
        'catalog_product_category',
        'catalog_category_product',
        'catalog_product_price',
        'catalog_product_attribute',
        'cataloginventory_stock',
        'inventory',
        'catalogsearch_fulltext',
    ];

    public function __construct(
        private readonly ProductResource $productResource,
        private readonly IndexerRegistry $indexerRegistry
    ) {
    }

    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context): void
    {
        $productIds = array_map('intval', array_values(
            $this->productResource->getProductsIdsBySkus(CreateTestCategoryWithProducts::PRODUCT_SKUS)
        ));
        if ($productIds === []) {
            return;
        }

        foreach (self::INDEXER_IDS as $indexerId) {
            try {
                $this->indexerRegistry->get($indexerId)->reindexList($productIds);
            } catch (Exception $exception) {
                continue;
            }
        }
    }
}
