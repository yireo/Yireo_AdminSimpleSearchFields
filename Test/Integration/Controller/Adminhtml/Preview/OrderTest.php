<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\Controller\Adminhtml\Preview;

use Magento\Framework\App\Request\Http;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderFactory;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class OrderTest extends AbstractBackendController
{
    protected $resource = 'Magento_Sales::actions_view';
    protected $uri = 'backend/simple_search/preview/order';
    protected $httpMethod = Http::METHOD_POST;

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testReturnsPlainTextPreview(): void
    {
        $orderId = (int)$this->getOrder()->getEntityId();

        $this->assertSame(['text' => '100000001 (' . $orderId . ')'], $this->dispatchPreview((string)$orderId));
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testAnonymousRequestDoesNotLeakOrderData(): void
    {
        $orderId = (int)$this->getOrder()->getEntityId();
        $this->_auth->logout();

        $this->getRequest()->setMethod(Http::METHOD_POST);
        $this->getRequest()->setPostValue('id', $orderId);
        $this->dispatch($this->uri);

        $this->assertStringNotContainsString('100000001', (string)$this->getResponse()->getBody());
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

    private function getOrder(): Order
    {
        return $this->_objectManager->get(OrderFactory::class)->create()->loadByIncrementId('100000001');
    }

    private function dispatchPreview(string $id): mixed
    {
        $this->getRequest()->setMethod(Http::METHOD_POST);
        $this->getRequest()->setPostValue('id', $id);
        $this->dispatch($this->uri);

        return json_decode((string)$this->getResponse()->getBody(), true);
    }
}
