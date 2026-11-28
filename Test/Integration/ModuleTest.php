<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration;

use Magento\Framework\App\Route\ConfigInterface as RouteConfig;
use Magento\Framework\Module\ModuleListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\AdminSimpleSearchFields\DataProvider\CustomerProvider;
use Yireo\AdminSimpleSearchFields\DataProvider\OrderProvider;
use Yireo\AdminSimpleSearchFields\DataProvider\ProductProvider;
use Yireo\AdminSimpleSearchFields\ViewModel\CustomerField;
use Yireo\AdminSimpleSearchFields\ViewModel\OrderField;
use Yireo\AdminSimpleSearchFields\ViewModel\ProductField;

/**
 * @magentoAppArea adminhtml
 */
class ModuleTest extends TestCase
{
    public function testModuleIsEnabled(): void
    {
        $moduleList = Bootstrap::getObjectManager()->get(ModuleListInterface::class);
        $this->assertTrue($moduleList->has('Yireo_AdminSimpleSearchFields'));
    }

    public function testAdminRouteIsRegistered(): void
    {
        $routeConfig = Bootstrap::getObjectManager()->get(RouteConfig::class);
        $this->assertSame('simple_search', $routeConfig->getRouteFrontName('simple_search', 'adminhtml'));
        $this->assertContains('Yireo_AdminSimpleSearchFields', $routeConfig->getModulesByFrontName('simple_search', 'adminhtml'));
    }

    /**
     * @dataProvider getClasses
     */
    public function testClassCanBeInstantiated(string $class): void
    {
        $this->assertInstanceOf($class, Bootstrap::getObjectManager()->create($class));
    }

    public static function getClasses(): array
    {
        return [
            [CustomerProvider::class],
            [OrderProvider::class],
            [ProductProvider::class],
            [CustomerField::class],
            [OrderField::class],
            [ProductField::class],
        ];
    }
}
