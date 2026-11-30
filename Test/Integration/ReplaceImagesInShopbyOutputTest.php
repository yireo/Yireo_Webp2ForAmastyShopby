<?php declare(strict_types=1);

namespace Yireo\Webp2ForAmastyShopby\Test\Integration;

use Amasty\Shopby\Plugin\Ajax\ProductListWrapper;
use Magento\Catalog\Block\Product\ListProduct;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\NextGenImages\Util\UrlConvertor;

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

    protected function tearDown(): void
    {
        foreach (['flowers.jpg', 'flowers.webp'] as $fileName) {
            $path = $this->getImagePath($fileName);
            if (is_file($path)) {
                unlink($path);
            }
        }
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
            . '<img src="' . $this->getImageUrl('flowers.jpg') . '" alt="Flowers"/></picture>';

        $this->assertSame($html, $this->renderProductList($html));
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

    private function renderProductList(string $html): string
    {
        $productListWrapper = $this->get(ProductListWrapper::class);
        $block = $this->get(LayoutInterface::class)->createBlock(ListProduct::class);
        return (string)$productListWrapper->afterToHtml($block, $html);
    }

    /**
     * @param string[] $handles
     */
    private function setLayoutHandles(array $handles): void
    {
        $layoutUpdate = $this->get(LayoutInterface::class)->getUpdate();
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
        $store = $this->get(StoreManagerInterface::class)->getStore();
        return $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . self::MEDIA_FOLDER . '/' . $fileName;
    }

    private function getImagePath(string $fileName): string
    {
        return $this->get(UrlConvertor::class)->getFilenameFromUrl($this->getImageUrl($fileName));
    }

    private function fixtureImageFiles(): void
    {
        $mediaPath = dirname($this->getImagePath('flowers.jpg'));
        if (!is_dir($mediaPath)) {
            mkdir($mediaPath, 0777, true);
        }

        $componentRegistrar = $this->get(ComponentRegistrar::class);
        $imagesPath = $componentRegistrar->getPath(ComponentRegistrar::MODULE, 'Yireo_Webp2')
            . '/view/frontend/web/images/test';

        foreach (['flowers.jpg', 'flowers.webp'] as $fileName) {
            copy($imagesPath . '/' . $fileName, $mediaPath . '/' . $fileName);
        }

        touch($mediaPath . '/flowers.webp', time() + 60);
    }

    /**
     * @template T of object
     * @param class-string<T> $className
     * @return T
     */
    private function get(string $className): object
    {
        $object = $this->objectManager->get($className);
        if (!$object instanceof $className) {
            $this->fail('Unable to get "' . $className . '" from the object manager');
        }

        return $object;
    }
}
