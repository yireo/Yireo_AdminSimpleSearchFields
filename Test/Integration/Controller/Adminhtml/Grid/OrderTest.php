<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\Controller\Adminhtml\Grid;

use Magento\Framework\App\Request\Http;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class OrderTest extends AbstractBackendController
{
    protected $resource = 'Magento_Sales::actions_view';
    protected $uri = 'backend/simple_search/grid/order';

    /**
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testGridShowsOrdersWithConfiguredColumns(): void
    {
        $this->getRequest()->setMethod(Http::METHOD_GET);
        $this->getRequest()->setParams(['search' => '100000001']);
        $this->dispatch($this->uri);
        $body = (string)$this->getResponse()->getBody();

        foreach (['ID', 'Increment ID', 'Actions'] as $header) {
            $this->assertMatchesRegularExpression('#<th[^>]*>\s*(<span[^>]*>)?\s*' . $header . '\s*#', $body);
        }

        $this->assertMatchesRegularExpression('#<tr[^>]+data-item-id="\d+"#', $body);
        $this->assertStringContainsString('100000001', $body);
    }
}
