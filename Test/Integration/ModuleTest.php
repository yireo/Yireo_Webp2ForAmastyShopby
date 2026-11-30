<?php declare(strict_types=1);

namespace Yireo\Webp2ForAmastyShopby\Test\Integration;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Module\ModuleList;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class ModuleTest extends TestCase
{
    public function testIfModuleIsRegistered(): void
    {
        $registrar = new ComponentRegistrar();
        $paths = $registrar->getPaths(ComponentRegistrar::MODULE);
        $this->assertArrayHasKey('Yireo_Webp2ForAmastyShopby', $paths);
    }

    public function testIfModuleAndDependenciesAreEnabled(): void
    {
        $moduleList = Bootstrap::getObjectManager()->create(ModuleList::class);
        $this->assertInstanceOf(ModuleList::class, $moduleList);
        foreach (['Yireo_Webp2ForAmastyShopby', 'Amasty_Shopby', 'Yireo_NextGenImages', 'Yireo_Webp2'] as $moduleName) {
            $this->assertTrue($moduleList->has($moduleName), 'Module "' . $moduleName . '" is not enabled');
        }
    }
}
