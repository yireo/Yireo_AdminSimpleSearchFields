<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\Controller\Adminhtml\Preview;

use Magento\Framework\App\Request\Http;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class OrderTest extends AbstractBackendController
{
    protected $resource = 'Magento_Sales::actions_view';
    protected $uri = 'backend/simple_search/preview/order';
    protected $httpMethod = Http::METHOD_POST;
}
