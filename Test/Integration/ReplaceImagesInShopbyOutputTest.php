<?php declare(strict_types=1);

namespace Yireo\Webp2ForAmastyShopby\Test\Integration;

use Amasty\Shopby\Plugin\Ajax\ProductListWrapper;
use Magento\Catalog\Block\Product\ListProduct;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea frontend
 */
class ReplaceImagesInShopbyOutputTest extends TestCase
{
    private const MEDIA_FOLDER = 'yireo_webp2foramastyshopby';

    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->fixtureImageFiles();
        $this->setLayoutHandles(['default', 'catalog_category_view']);
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_webp2/settings/enabled 1
     */
    public function testReplacesImageWithWebpPicture(): void
    {
        $html = $this->renderProductList($this->getImageHtml());

        $this->assertStringContainsString('<picture', $html);
        $this->assertStringContainsString('type="image/webp"', $html);
        $this->assertStringContainsString(self::MEDIA_FOLDER . '/flowers.webp', $html);
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 0
     * @magentoConfigFixture current_store yireo_webp2/settings/enabled 1
     */
    public function testLeavesHtmlUnchangedWhenDisabled(): void
    {
        $html = $this->getImageHtml();

        $this->assertSame($html, $this->renderProductList($html));
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_webp2/settings/enabled 1
     */
    public function testLeavesHtmlUnchangedForSkippedHandle(): void
    {
        $this->setLayoutHandles(['default', 'catalog_category_view', 'nextgenimages_skip']);
        $html = $this->getImageHtml();

        $this->assertSame($html, $this->renderProductList($html));
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_webp2/settings/enabled 1
     */
    public function testLeavesHtmlUnchangedForEmailHandle(): void
    {
        $this->setLayoutHandles(['default', 'sales_email_order_items']);
        $html = $this->getImageHtml();

        $this->assertSame($html, $this->renderProductList($html));
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_webp2/settings/enabled 1
     */
    public function testLeavesExistingPictureAlone(): void
    {
        $html = '<picture><source type="image/webp" srcset="' . $this->getImageUrl('flowers.webp') . '">'
            . $this->getImageHtml() . '</picture>';

        $result = $this->renderProductList($html);

        $this->assertSame(1, substr_count($result, '<picture'));
        $this->assertSame(1, substr_count($result, 'type="image/webp"'));
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_webp2/settings/enabled 1
     */
    public function testLeavesExternalImageAlone(): void
    {
        $html = '<div class="product-item"><img src="https://example.com/some/image.jpg" alt="external"/></div>';

        $result = $this->renderProductList($html);

        $this->assertStringNotContainsString('<picture', $result);
        $this->assertStringContainsString('https://example.com/some/image.jpg', $result);
    }

    private function renderProductList(string $html): mixed
    {
        $productListWrapper = $this->objectManager->get(ProductListWrapper::class);
        $block = $this->objectManager->get(LayoutInterface::class)->createBlock(ListProduct::class);

        return $productListWrapper->afterToHtml($block, $html);
    }

    /**
     * @param string[] $handles
     */
    private function setLayoutHandles(array $handles): void
    {
        $layoutUpdate = $this->objectManager->get(LayoutInterface::class)->getUpdate();
        foreach ($layoutUpdate->getHandles() as $handle) {
            $layoutUpdate->removeHandle($handle);
        }

        $layoutUpdate->addHandle($handles);
    }

    private function getImageHtml(): string
    {
        return '<div class="product-item"><img class="product-image-photo" src="'
            . $this->getImageUrl('flowers.jpg') . '" alt="Flowers"/></div>';
    }

    private function getImageUrl(string $fileName): string
    {
        $store = $this->objectManager->get(StoreManagerInterface::class)->getStore();
        return $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . self::MEDIA_FOLDER . '/' . $fileName;
    }

    private function fixtureImageFiles(): void
    {
        $mediaPath = $this->objectManager->get(DirectoryList::class)->getPath(DirectoryList::MEDIA)
            . '/' . self::MEDIA_FOLDER;
        if (!is_dir($mediaPath)) {
            mkdir($mediaPath, 0777, true);
        }

        $componentRegistrar = $this->objectManager->get(ComponentRegistrar::class);
        $imagesPath = $componentRegistrar->getPath(ComponentRegistrar::MODULE, 'Yireo_Webp2')
            . '/view/frontend/web/images/test';

        foreach (['flowers.jpg', 'flowers.webp'] as $fileName) {
            copy($imagesPath . '/' . $fileName, $mediaPath . '/' . $fileName);
        }

        touch($mediaPath . '/flowers.webp', time() + 60);
    }
}
