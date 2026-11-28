<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\DataProvider;

use Magento\Framework\App\Request\Http;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\AdminSimpleSearchFields\DataProvider\OrderProvider;

/**
 * @magentoAppArea adminhtml
 * @magentoDataFixture Magento/Sales/_files/order.php
 */
class OrderProviderTest extends TestCase
{
    /**
     * @dataProvider getSearches
     */
    public function testSearchMatchesIncrementId(string $search, array $expectedIncrementIds): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $request = $objectManager->create(Http::class);
        $request->setParams(['search' => $search]);

        $provider = $objectManager->create(OrderProvider::class, ['request' => $request]);
        $incrementIds = array_map(fn (OrderInterface $order) => $order->getIncrementId(), $provider->getItems());

        $this->assertSame($expectedIncrementIds, array_values($incrementIds));
    }

    public static function getSearches(): array
    {
        return [
            'full increment ID' => ['100000001', ['100000001']],
            'partial increment ID' => ['00001', ['100000001']],
            'unknown' => ['999999999', []],
        ];
    }
}
