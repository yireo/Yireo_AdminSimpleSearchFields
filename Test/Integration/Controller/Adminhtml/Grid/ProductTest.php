<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\Controller\Adminhtml\Grid;

use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class ProductTest extends AbstractBackendController
{
    protected $resource = 'Magento_Catalog::products';
    protected $uri = 'backend/simple_search/grid/product';

    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     */
    public function testGridRendersAllowedColumns(): void
    {
        $this->dispatch($this->uri);

        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('data-field="sku"', $body);
        $this->assertStringContainsString('data-field="name"', $body);
    }

    public function testInvalidFieldIdIsDropped(): void
    {
        $this->getRequest()->setParam('field_id', "xyzzyField'</script>");
        $this->getRequest()->setParam('modal_id', 'xyzzy Modal');
        $this->dispatch($this->uri);

        $body = (string)$this->getResponse()->getBody();
        $this->assertStringNotContainsString('xyzzy', $body);
    }

    public function testColumnsOutsideAllowListAreNotRendered(): void
    {
        $layout = $this->_objectManager->get(LayoutInterface::class);
        $layout->getUpdate()->addHandle('simple_search_grid_product');
        $layout->generateXml();
        $layout->generateElements();

        $block = $layout->getBlock('product.search.grid.table');
        $this->assertNotFalse($block);
        $block->setFields(['sku' => 'SKU', 'cost' => 'Cost', 'price' => 'Price']);

        $html = $block->toHtml();
        $this->assertStringContainsString('data-field="sku"', $html);
        $this->assertStringNotContainsString('data-field="cost"', $html);
        $this->assertStringNotContainsString('data-field="price"', $html);
    }
}
