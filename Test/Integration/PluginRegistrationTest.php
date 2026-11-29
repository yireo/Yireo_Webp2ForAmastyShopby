<?php declare(strict_types=1);

namespace Yireo\Webp2ForAmastyShopby\Test\Integration;

use Amasty\Shopby\Plugin\Ajax\ProductListWrapper;
use Magento\Framework\Interception\DefinitionInterface;
use Magento\Framework\Interception\InterceptorInterface;
use Magento\Framework\Interception\PluginListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\Webp2ForAmastyShopby\Plugin\ReplaceImagesInShopbyOutputPlugin;

/**
 * @magentoAppArea frontend
 */
class PluginRegistrationTest extends TestCase
{
    private const PLUGIN_NAME = 'yireo_webp2_patch_amasty_shopby_productlistwrapper';

    public function testPluginIsRegisteredOnProductListWrapper(): void
    {
        $pluginList = Bootstrap::getObjectManager()->get(PluginListInterface::class);
        $next = (array)$pluginList->getNext(ProductListWrapper::class, 'afterToHtml');

        $this->assertContains(self::PLUGIN_NAME, (array)($next[DefinitionInterface::LISTENER_AFTER] ?? []));
        $this->assertInstanceOf(
            ReplaceImagesInShopbyOutputPlugin::class,
            $pluginList->getPlugin(ProductListWrapper::class, self::PLUGIN_NAME)
        );
    }

    public function testProductListWrapperIsIntercepted(): void
    {
        $productListWrapper = Bootstrap::getObjectManager()->get(ProductListWrapper::class);

        $this->assertInstanceOf(InterceptorInterface::class, $productListWrapper);
    }
}
