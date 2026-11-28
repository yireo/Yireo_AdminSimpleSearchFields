<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\Controller\Adminhtml\Grid;

use Magento\Framework\App\Request\Http;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class ProductTest extends AbstractBackendController
{
    protected $resource = 'Magento_Catalog::products';
    protected $uri = 'backend/simple_search/grid/product';

    /**
     * @magentoDataFixture Magento/Catalog/_files/multiple_products.php
     */
    public function testGridShowsProductsWithConfiguredColumns(): void
    {
        $body = $this->dispatchGrid([]);

        foreach (['ID', 'SKU', 'Name', 'Actions'] as $header) {
            $this->assertMatchesRegularExpression('#<th[^>]*>\s*(<span[^>]*>)?\s*' . $header . '\s*#', $body);
        }

        $this->assertStringContainsString('data-item-id="10"', $body);
        $this->assertStringContainsString('Simple Product1', $body);
        $this->assertStringContainsString('data-role="closeBtn"', $body);
        $this->assertStringContainsString('data-grid-search-control', $body);
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/multiple_products.php
     */
    public function testGridFiltersBySearch(): void
    {
        $body = $this->dispatchGrid(['search' => 'simple2']);

        $this->assertStringContainsString('data-item-id="11"', $body);
        $this->assertStringNotContainsString('data-item-id="10"', $body);
        $this->assertStringNotContainsString('data-item-id="12"', $body);
        $this->assertStringContainsString('value="simple2"', $body);
    }

    public function testGridShowsEmptyRowWithoutResults(): void
    {
        $body = $this->dispatchGrid(['search' => 'does-not-exist-' . uniqid()]);

        $this->assertStringNotContainsString('data-item-id=', $body);
        $this->assertStringContainsString('No items found', $body);
    }

    public function testGridEscapesRequestParameters(): void
    {
        $payload = "x');alert(1);//\"><script>alert(1)</script>";
        $body = $this->dispatchGrid(['search' => $payload, 'field_id' => $payload, 'modal_id' => $payload]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
        $this->assertStringNotContainsString("x');alert(1);//", $body);
    }

    public function testGridUsesBlankLayoutWithoutMenu(): void
    {
        $body = $this->dispatchGrid([]);

        $this->assertStringNotContainsString('data-ui-id="menu-magento-backend-dashboard"', $body);
        $this->assertStringNotContainsString('class="admin__menu"', $body);
    }

    public function testPostRequestIsNotAccepted(): void
    {
        $this->getRequest()->setMethod(Http::METHOD_POST);
        $this->dispatch($this->uri);

        $this->assertSame(404, $this->getResponse()->getHttpResponseCode());
    }

    private function dispatchGrid(array $params): string
    {
        $this->getRequest()->setMethod(Http::METHOD_GET);
        $this->getRequest()->setParams($params);
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());

        return (string)$this->getResponse()->getBody();
    }
}
