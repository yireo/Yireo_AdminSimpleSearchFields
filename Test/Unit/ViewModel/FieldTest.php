<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Unit\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use PHPUnit\Framework\TestCase;
use Yireo\AdminSimpleSearchFields\DataProvider\CustomerProvider;
use Yireo\AdminSimpleSearchFields\DataProvider\OrderProvider;
use Yireo\AdminSimpleSearchFields\DataProvider\ProductProvider;
use Yireo\AdminSimpleSearchFields\ViewModel\CustomerField;
use Yireo\AdminSimpleSearchFields\ViewModel\FieldInterface;
use Yireo\AdminSimpleSearchFields\ViewModel\OrderField;
use Yireo\AdminSimpleSearchFields\ViewModel\ProductField;

class FieldTest extends TestCase
{
    /**
     * @dataProvider getFields
     */
    public function testDefaults(
        string $fieldClass,
        string $providerClass,
        string $fieldName,
        string $gridLabel,
        string $type
    ): void {
        $provider = $this->createMock($providerClass);
        $field = new $fieldClass($provider);

        $this->assertInstanceOf(FieldInterface::class, $field);
        $this->assertInstanceOf(ArgumentInterface::class, $field);
        $this->assertSame($fieldName, $field->getFieldName());
        $this->assertSame($gridLabel, $field->getGridLabel());
        $this->assertSame('simple_search/preview/' . $type, $field->getLabelAjaxUrl());
        $this->assertSame('simple_search/grid/' . $type, $field->getSearchAjaxUrl());
        $this->assertSame($provider, $field->getItemProvider());
    }

    /**
     * @dataProvider getFields
     */
    public function testOverrides(string $fieldClass, string $providerClass): void
    {
        $field = new $fieldClass(
            $this->createMock($providerClass),
            'custom_id',
            'Custom label',
            'custom/preview/url',
            'custom/grid/url'
        );

        $this->assertSame('custom_id', $field->getFieldName());
        $this->assertSame('Custom label', $field->getGridLabel());
        $this->assertSame('custom/preview/url', $field->getLabelAjaxUrl());
        $this->assertSame('custom/grid/url', $field->getSearchAjaxUrl());
    }

    public static function getFields(): array
    {
        return [
            'customer' => [CustomerField::class, CustomerProvider::class, 'customer_id', 'Choose a customer', 'customer'],
            'order' => [OrderField::class, OrderProvider::class, 'order_id', 'Choose an order', 'order'],
            'product' => [ProductField::class, ProductProvider::class, 'product_id', 'Choose a product', 'product'],
        ];
    }
}
