<?php

declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\DataProvider;

use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\RequestInterface;

abstract class AbstractItemProvider implements ItemProviderInterface
{
    public const DEFAULT_LIMIT = 10;
    public const MAX_LIMIT = 100;
    public const MAX_SEARCH_LENGTH = 100;
    public const MAX_PAGE = 1000;

    public function __construct(
        protected SearchCriteriaBuilder $searchCriteriaBuilder,
        protected FilterBuilder $filterBuilder,
        protected RequestInterface $request
    ) {
    }

    abstract public function getItems(): array;

    abstract public function getSearchableFields(): array;

    public function getSearchCriteria(): SearchCriteria
    {
        $this->searchCriteriaBuilder->setPageSize($this->getLimit());
        $this->searchCriteriaBuilder->setCurrentPage($this->getPage());

        if ($this->hasSearch()) {
            $this->searchCriteriaBuilder->addFilters($this->getSearchFilters());
        }

        return $this->searchCriteriaBuilder->create();
    }

    public function getSearch(): string
    {
        $search = $this->request->getParam('search');
        if (!is_string($search)) {
            return '';
        }

        return mb_substr(trim($search, " \f\n\r\t\v\x00"), 0, self::MAX_SEARCH_LENGTH);
    }

    public function getSearchFilters(): array
    {
        $value = '%' . addcslashes($this->getSearch(), '%_\\') . '%';
        $filters = [];
        foreach ($this->getSearchableFields() as $searchableField) {
            $filters[] = $this->filterBuilder
                ->setField($searchableField)
                ->setConditionType('like')
                ->setValue($value)
                ->create();
        }

        return $filters;
    }

    public function hasSearch(): bool
    {
        return $this->getSearch() !== '';
    }

    public function getLimit(): int
    {
        $limit = (int)$this->request->getParam('limit');
        if ($limit <= 0) {
            return self::DEFAULT_LIMIT;
        }

        return min($limit, self::MAX_LIMIT);
    }

    public function getPage(): int
    {
        return min(max(1, (int)$this->request->getParam('page')), self::MAX_PAGE);
    }
}
