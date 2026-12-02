<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Unit\DataProvider;

use Magento\Framework\Api\Filter;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\TestCase;
use Yireo\AdminSimpleSearchFields\DataProvider\AbstractItemProvider;

class AbstractItemProviderTest extends TestCase
{
    public function testLimitDefaultsAndIsCapped(): void
    {
        $this->assertSame(10, $this->getProvider([])->getLimit());
        $this->assertSame(10, $this->getProvider(['limit' => '-5'])->getLimit());
        $this->assertSame(25, $this->getProvider(['limit' => '25'])->getLimit());
        $this->assertSame(100, $this->getProvider(['limit' => '1000000'])->getLimit());
    }

    public function testPageIsAtLeastOneAndIsCapped(): void
    {
        $this->assertSame(1, $this->getProvider([])->getPage());
        $this->assertSame(1, $this->getProvider(['page' => '-3'])->getPage());
        $this->assertSame(4, $this->getProvider(['page' => '4'])->getPage());
        $this->assertSame(1000, $this->getProvider(['page' => '999999999999'])->getPage());
    }

    public function testSearchIsTrimmedAndCapped(): void
    {
        $this->assertSame('', $this->getProvider([])->getSearch());
        $this->assertSame('', $this->getProvider(['search' => ['foo']])->getSearch());
        $this->assertSame('foo', $this->getProvider(['search' => "  foo\n"])->getSearch());
        $this->assertSame(100, mb_strlen($this->getProvider(['search' => str_repeat('a', 500)])->getSearch()));
        $this->assertFalse($this->getProvider(['search' => '   '])->hasSearch());
    }

    public function testSearchFiltersEscapeLikeWildcards(): void
    {
        $values = [];
        $filterBuilder = $this->createMock(FilterBuilder::class);
        $filterBuilder->method('setField')->willReturnSelf();
        $filterBuilder->method('setConditionType')->willReturnSelf();
        $filterBuilder->method('setValue')->willReturnCallback(
            function (string $value) use (&$values, $filterBuilder) {
                $values[] = $value;
                return $filterBuilder;
            }
        );
        $filterBuilder->method('create')->willReturn($this->createMock(Filter::class));

        $filters = $this->getProvider(['search' => 'a%b_c\\d'], $filterBuilder)->getSearchFilters();

        $this->assertCount(2, $filters);
        $this->assertSame(['%a\\%b\\_c\\\\d%', '%a\\%b\\_c\\\\d%'], $values);
    }

    public function testSearchIsTrimmedOfNullBytesAndCappedOnCharacters(): void
    {
        $this->assertSame('foo', $this->getProvider(['search' => "\x00foo\x00"])->getSearch());

        $search = $this->getProvider(['search' => str_repeat('é', 150)])->getSearch();
        $this->assertSame(str_repeat('é', 100), $search);
    }

    public function testSearchCriteriaWithoutSearchHasNoFilters(): void
    {
        $searchCriteria = $this->createMock(SearchCriteria::class);
        $searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->expects($this->once())->method('setPageSize')->with(25);
        $searchCriteriaBuilder->expects($this->once())->method('setCurrentPage')->with(3);
        $searchCriteriaBuilder->expects($this->never())->method('addFilters');
        $searchCriteriaBuilder->method('create')->willReturn($searchCriteria);

        $provider = $this->getProvider(['limit' => '25', 'page' => '3', 'search' => '  '], null, $searchCriteriaBuilder);
        $this->assertSame($searchCriteria, $provider->getSearchCriteria());
    }

    public function testSearchCriteriaWithSearchAddsAllFieldsAsOneFilterGroup(): void
    {
        $filter = $this->createMock(Filter::class);
        $filterBuilder = $this->createMock(FilterBuilder::class);
        $filterBuilder->method('setField')->willReturnSelf();
        $filterBuilder->method('setConditionType')->willReturnSelf();
        $filterBuilder->method('setValue')->willReturnSelf();
        $filterBuilder->method('create')->willReturn($filter);

        $searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $searchCriteriaBuilder->expects($this->once())->method('setPageSize')->with(10);
        $searchCriteriaBuilder->expects($this->once())->method('setCurrentPage')->with(1);
        $searchCriteriaBuilder->expects($this->once())->method('addFilters')->with([$filter, $filter]);
        $searchCriteriaBuilder->method('create')->willReturn($this->createMock(SearchCriteria::class));

        $this->getProvider(['search' => 'foo'], $filterBuilder, $searchCriteriaBuilder)->getSearchCriteria();
    }

    private function getProvider(
        array $params,
        ?FilterBuilder $filterBuilder = null,
        ?SearchCriteriaBuilder $searchCriteriaBuilder = null
    ): AbstractItemProvider {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            fn (string $name) => $params[$name] ?? null
        );

        return new class(
            $searchCriteriaBuilder ?? $this->createMock(SearchCriteriaBuilder::class),
            $filterBuilder ?? $this->createMock(FilterBuilder::class),
            $request
        ) extends AbstractItemProvider {
            public function getItems(): array
            {
                return [];
            }

            public function getSearchableFields(): array
            {
                return ['name', 'sku'];
            }
        };
    }
}
