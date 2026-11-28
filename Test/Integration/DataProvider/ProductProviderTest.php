<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\DataProvider;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\App\Request\Http;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\AdminSimpleSearchFields\DataProvider\ProductProvider;

/**
 * @magentoAppArea adminhtml
 * @magentoDataFixture Magento/Catalog/_files/multiple_products.php
 */
class ProductProviderTest extends TestCase
{
    /**
     * @dataProvider getSearches
     */
    public function testSearchMatchesSkuOrName(string $search, array $expectedSkus): void
    {
        $this->assertSame($expectedSkus, $this->getSkus(['search' => $search]));
    }

    public static function getSearches(): array
    {
        return [
            'part of SKU' => ['mple2', ['simple2']],
            'part of name' => ['Product3', ['simple3']],
            'unknown' => ['does-not-exist', []],
            'percent wildcard' => ['%', []],
            'underscore wildcard' => ['simple_', []],
        ];
    }

    public function testPaging(): void
    {
        $firstPage = $this->getSkus(['search' => 'simple', 'limit' => '1', 'page' => '1']);
        $secondPage = $this->getSkus(['search' => 'simple', 'limit' => '1', 'page' => '2']);

        $this->assertCount(1, $firstPage);
        $this->assertCount(1, $secondPage);
        $this->assertNotSame($firstPage, $secondPage);
        $this->assertCount(3, $this->getSkus(['search' => 'simple']));
    }

    private function getSkus(array $params): array
    {
        $objectManager = Bootstrap::getObjectManager();
        $request = $objectManager->create(Http::class);
        $request->setParams($params);

        $provider = $objectManager->create(ProductProvider::class, ['request' => $request]);
        $skus = array_map(fn (ProductInterface $product) => $product->getSku(), $provider->getItems());
        sort($skus);

        return array_values($skus);
    }
}
