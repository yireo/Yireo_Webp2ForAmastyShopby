<?php declare(strict_types=1);

namespace Yireo\Webp2ForAmastyShopbyTestFixture\Setup\Patch\Data;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Products without an image show the JPEG placeholder, which is a static file that is available in every environment
 */
class CreateTestCategoryWithProducts implements DataPatchInterface
{
    private const CATEGORY_NAME = 'Yireo Webp2 Amasty Shopby';
    private const CATEGORY_URL_KEY = 'yireo-webp2-amasty-shopby';
    public const PRODUCT_SKUS = ['yireo-webp2-amasty-shopby-1', 'yireo-webp2-amasty-shopby-2'];

    public function __construct(
        private readonly CategoryFactory $categoryFactory,
        private readonly CategoryResource $categoryResource,
        private readonly CategoryCollectionFactory $categoryCollectionFactory,
        private readonly ProductFactory $productFactory,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly State $appState
    ) {
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }

    public function apply(): self
    {
        $this->appState->emulateAreaCode(Area::AREA_ADMINHTML, function (): void {
            $this->createFixtures();
        });

        return $this;
    }

    private function createFixtures(): void
    {
        $categoryId = $this->getCategoryId();
        foreach (self::PRODUCT_SKUS as $index => $sku) {
            $this->createProduct($sku, $index + 1, $categoryId);
        }
    }

    private function getCategoryId(): int
    {
        $rootCategoryId = (int)$this->storeManager->getGroup()->getRootCategoryId();
        $collection = $this->categoryCollectionFactory->create();
        $collection->addAttributeToFilter('name', self::CATEGORY_NAME);
        $collection->addFieldToFilter('parent_id', $rootCategoryId);
        $categoryIds = $collection->getAllIds();
        if ($categoryIds !== []) {
            return (int)reset($categoryIds);
        }

        /** @var Category $parentCategory */
        $parentCategory = $this->categoryFactory->create();
        $this->categoryResource->load($parentCategory, $rootCategoryId);

        /** @var Category $category */
        $category = $this->categoryFactory->create();
        $category->setData([
            'name' => self::CATEGORY_NAME,
            'url_key' => self::CATEGORY_URL_KEY,
            'parent_id' => $rootCategoryId,
            'path' => $parentCategory->getPath(),
            'is_active' => 1,
            'include_in_menu' => 0,
            'is_anchor' => 1,
            'available_sort_by' => ['position'],
            'default_sort_by' => 'position',
            'store_id' => 0,
            'display_mode' => Category::DM_PRODUCT,
        ]);
        $this->categoryResource->save($category);

        $categoryId = $category->getId();

        return is_numeric($categoryId) ? (int)$categoryId : 0;
    }

    private function createProduct(string $sku, int $number, int $categoryId): void
    {
        try {
            $this->productRepository->get($sku);
            return;
        } catch (NoSuchEntityException $exception) {
            $product = $this->productFactory->create();
        }

        $product->setSku($sku);
        $product->setName('Yireo Webp2 Amasty Shopby Product ' . $number);
        $product->setUrlKey($sku);
        $product->setTypeId(Type::TYPE_SIMPLE);
        $product->setAttributeSetId($product->getDefaultAttributeSetId());
        $product->setPrice(10.00 * $number);
        $product->setWeight(1);
        $product->setStatus(Status::STATUS_ENABLED);
        $product->setVisibility(Visibility::VISIBILITY_BOTH);
        $product->setWebsiteIds([(int)$this->storeManager->getWebsite()->getId()]);
        $product->setCategoryIds([$categoryId]);
        $product->setStockData(['qty' => 100, 'is_in_stock' => 1, 'manage_stock' => 1, 'use_config_manage_stock' => 0]);

        $this->productRepository->save($product);
    }
}
