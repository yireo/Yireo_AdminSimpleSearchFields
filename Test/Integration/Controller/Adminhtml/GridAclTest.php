<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\Controller\Adminhtml;

use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class GridAclTest extends AbstractBackendController
{
    /**
     * @dataProvider getGrids
     */
    public function testGridDeniesAccessWithoutAclResource(string $uri, string $resource): void
    {
        $acl = $this->_objectManager->get(AclBuilder::class)->getAcl();
        $acl->deny($this->_auth->getUser()->getRoles(), $resource);

        $this->dispatch($uri);
        $this->assertSame(403, $this->getResponse()->getHttpResponseCode());
    }

    /**
     * @dataProvider getGrids
     */
    public function testGridIsNotRenderedForAnonymousVisitors(string $uri, string $resource): void
    {
        $this->_auth->logout();

        $this->dispatch($uri);
        $this->assertStringNotContainsString('data-grid-search-control', (string)$this->getResponse()->getBody());
    }

    public static function getGrids(): array
    {
        return [
            ['backend/simple_search/grid/customer', 'Magento_Customer::manage'],
            ['backend/simple_search/grid/order', 'Magento_Sales::actions_view'],
            ['backend/simple_search/grid/product', 'Magento_Catalog::products'],
        ];
    }
}
