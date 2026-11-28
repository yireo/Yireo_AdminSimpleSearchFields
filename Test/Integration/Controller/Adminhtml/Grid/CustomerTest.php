<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\Controller\Adminhtml\Grid;

use Magento\Framework\App\Request\Http;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class CustomerTest extends AbstractBackendController
{
    protected $resource = 'Magento_Customer::manage';
    protected $uri = 'backend/simple_search/grid/customer';

    /**
     * @magentoDataFixture Magento/Customer/_files/customer.php
     */
    public function testGridShowsCustomersWithConfiguredColumns(): void
    {
        $body = $this->dispatchGrid([]);

        foreach (['ID', 'First name', 'Last name', 'Email', 'Actions'] as $header) {
            $this->assertMatchesRegularExpression('#<th[^>]*>\s*(<span[^>]*>)?\s*' . $header . '\s*#', $body);
        }

        $this->assertStringContainsString('data-item-id="1"', $body);
        $this->assertStringContainsString('customer@example.com', $body);
    }

    /**
     * @magentoDataFixture Magento/Customer/_files/customer.php
     */
    public function testGridFindsCustomerBySearch(): void
    {
        $this->assertStringContainsString('customer@example.com', $this->dispatchGrid(['search' => 'Smith']));
    }

    /**
     * @magentoDataFixture Magento/Customer/_files/customer.php
     */
    public function testGridHidesCustomerNotMatchingSearch(): void
    {
        $this->assertStringNotContainsString('customer@example.com', $this->dispatchGrid(['search' => 'does-not-exist']));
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
