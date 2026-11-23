<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\Controller\Adminhtml\Preview;

use Magento\Framework\App\Request\Http;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class CustomerTest extends AbstractBackendController
{
    protected $resource = 'Magento_Customer::manage';
    protected $uri = 'backend/simple_search/preview/customer';
    protected $httpMethod = Http::METHOD_POST;

    /**
     * @magentoDataFixture Magento/Customer/_files/customer.php
     */
    public function testReturnsPlainTextPreview(): void
    {
        $this->getRequest()->setMethod(Http::METHOD_POST);
        $this->getRequest()->setPostValue('id', 1);
        $this->dispatch($this->uri);

        $data = json_decode((string)$this->getResponse()->getBody(), true);
        $this->assertIsArray($data);
        $this->assertSame('John Smith <customer@example.com>', $data['text']);
        $this->assertSame('customer@example.com', $data['email']);
    }

    /**
     * @magentoDataFixture Magento/Customer/_files/customer.php
     */
    public function testAnonymousRequestDoesNotLeakCustomerData(): void
    {
        $this->_auth->logout();

        $this->getRequest()->setMethod(Http::METHOD_POST);
        $this->getRequest()->setPostValue('id', 1);
        $this->dispatch($this->uri);

        $this->assertStringNotContainsString('customer@example.com', (string)$this->getResponse()->getBody());
    }

    /**
     * @dataProvider getInvalidIds
     */
    public function testInvalidIdReturnsNoData(string $id): void
    {
        $this->getRequest()->setMethod(Http::METHOD_POST);
        $this->getRequest()->setPostValue('id', $id);
        $this->dispatch($this->uri);

        $data = json_decode((string)$this->getResponse()->getBody(), true);
        $this->assertSame(['text' => 'No data found'], $data);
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
}
