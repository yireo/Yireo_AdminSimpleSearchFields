<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\Controller\Adminhtml\Preview;

use Magento\Framework\App\Request\Http;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class ProductTest extends AbstractBackendController
{
    protected $resource = 'Magento_Catalog::products';
    protected $uri = 'backend/simple_search/preview/product';
    protected $httpMethod = Http::METHOD_POST;

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testReturnsPlainTextPreview(): void
    {
        $this->assertSame(['text' => 'Simple Product (simple)'], $this->dispatchPreview('1'));
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testAnonymousRequestDoesNotLeakProductData(): void
    {
        $this->_auth->logout();

        $this->getRequest()->setMethod(Http::METHOD_POST);
        $this->getRequest()->setPostValue('id', 1);
        $this->dispatch($this->uri);

        $this->assertStringNotContainsString('Simple Product (simple)', (string)$this->getResponse()->getBody());
    }

    /**
     * @dataProvider getInvalidIds
     */
    public function testInvalidIdReturnsNoData(string $id): void
    {
        $this->assertSame(['text' => 'No data found'], $this->dispatchPreview($id));
    }

    public static function getInvalidIds(): array
    {
        return [['0'], ['-1'], ['abc'], ['999999']];
    }

    public function testGetRequestIsNotAccepted(): void
    {
        $this->getRequest()->setMethod(Http::METHOD_GET);
        $this->getRequest()->setParam('id', 1);
        $this->dispatch($this->uri);

        $this->assertSame(404, $this->getResponse()->getHttpResponseCode());
    }

    private function dispatchPreview(string $id): mixed
    {
        $this->getRequest()->setMethod(Http::METHOD_POST);
        $this->getRequest()->setPostValue('id', $id);
        $this->dispatch($this->uri);

        return json_decode((string)$this->getResponse()->getBody(), true);
    }
}
