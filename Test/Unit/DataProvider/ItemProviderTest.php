<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Unit\DataProvider;

use Magento\Catalog\Api\Data\ProductSearchResultsInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerSearchResultsInterface;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\RequestInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use PHPUnit\Framework\TestCase;
use Yireo\AdminSimpleSearchFields\DataProvider\AbstractItemProvider;
use Yireo\AdminSimpleSearchFields\DataProvider\CustomerProvider;
use Yireo\AdminSimpleSearchFields\DataProvider\OrderProvider;
use Yireo\AdminSimpleSearchFields\DataProvider\ProductProvider;

class ItemProviderTest extends TestCase
{
    /**
     * @dataProvider getProviders
     */
    public function testSearchableFields(string $providerClass, string $repositoryClass, string $resultClass, array $fields): void
    {
        $provider = $this->getProvider($providerClass, $this->createMock($repositoryClass));
        $this->assertInstanceOf(AbstractItemProvider::class, $provider);
        $this->assertSame($fields, $provider->getSearchableFields());
    }

    /**
     * @dataProvider getProviders
     */
    public function testItemsAreLoadedFromRepositoryWithSearchCriteria(
        string $providerClass,
        string $repositoryClass,
        string $resultClass,
        array $fields
    ): void {
        $searchCriteria = $this->createMock(SearchCriteria::class);
        $items = [new \stdClass(), new \stdClass()];

        $searchResults = $this->createMock($resultClass);
        $searchResults->method('getItems')->willReturn($items);

        $repository = $this->createMock($repositoryClass);
        $repository->expects($this->once())->method('getList')->with($searchCriteria)->willReturn($searchResults);

        $searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->method('create')->willReturn($searchCriteria);

        $provider = $this->getProvider($providerClass, $repository, $searchCriteriaBuilder);
        $this->assertSame($items, $provider->getItems());
    }

    public static function getProviders(): array
    {
        return [
            'customer' => [
                CustomerProvider::class,
                CustomerRepositoryInterface::class,
                CustomerSearchResultsInterface::class,
                ['firstname', 'middlename', 'lastname', 'email'],
            ],
            'order' => [
                OrderProvider::class,
                OrderRepositoryInterface::class,
                OrderSearchResultInterface::class,
                ['increment_id'],
            ],
            'product' => [
                ProductProvider::class,
                ProductRepositoryInterface::class,
                ProductSearchResultsInterface::class,
                ['name', 'sku'],
            ],
        ];
    }

    private function getProvider(
        string $providerClass,
        object $repository,
        ?SearchCriteriaBuilder $searchCriteriaBuilder = null
    ): AbstractItemProvider {
        return new $providerClass(
            $repository,
            $searchCriteriaBuilder ?? $this->createMock(SearchCriteriaBuilder::class),
            $this->createMock(FilterBuilder::class),
            $this->createMock(RequestInterface::class)
        );
    }
}
