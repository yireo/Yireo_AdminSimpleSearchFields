<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\View;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\AdminSimpleSearchFields\ViewModel\CustomerField;
use Yireo\AdminSimpleSearchFields\ViewModel\OrderField;
use Yireo\AdminSimpleSearchFields\ViewModel\ProductField;

/**
 * @magentoAppArea adminhtml
 */
class FieldTemplateTest extends TestCase
{
    /**
     * @dataProvider getFields
     */
    public function testFieldRendersInputPreviewAndModal(string $fieldClass, string $fieldName, string $type): void
    {
        $html = $this->render($fieldClass, ['value' => '42', 'field_label' => 'My label']);

        $this->assertStringContainsString('id="' . $fieldName . '" name="' . $fieldName . '"', $html);
        $this->assertStringContainsString('value="42"', $html);
        $this->assertStringContainsString('<span>My label</span>', $html);
        $this->assertStringContainsString('id="' . $fieldName . '-preview"', $html);
        $this->assertStringContainsString('class="' . $fieldName . '-search-modal-open"', $html);
        $this->assertStringContainsString('id="' . $fieldName . '-search-modal"', $html);
        $this->assertStringContainsString('simple_search/preview/' . $type, $html);
        $this->assertMatchesRegularExpression(
            '#simple_search/grid/' . $type . '/[^\']*field_id/' . $fieldName . '/[^\']*modal_id/' . $fieldName . '-search-modal#',
            $html
        );
    }

    public static function getFields(): array
    {
        return [
            'customer' => [CustomerField::class, 'customer_id', 'customer'],
            'order' => [OrderField::class, 'order_id', 'order'],
            'product' => [ProductField::class, 'product_id', 'product'],
        ];
    }

    public function testFieldNameCanBeOverridden(): void
    {
        $html = $this->render(ProductField::class, ['field_name' => 'related_product']);

        $this->assertStringContainsString('id="related_product" name="related_product"', $html);
        $this->assertStringContainsString("var fieldName = 'related_product';", $html);
        $this->assertStringNotContainsString('id="product_id"', $html);
    }

    public function testFieldEscapesValueAndLabel(): void
    {
        $html = $this->render(CustomerField::class, [
            'value' => '"><script>alert(1)</script>',
            'field_label' => '<b>label</b>',
        ]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<b>label</b>', $html);
    }

    private function render(string $fieldClass, array $data): string
    {
        $objectManager = Bootstrap::getObjectManager();
        $block = $objectManager->get(LayoutInterface::class)->createBlock(Template::class, '', ['data' => $data]);
        $block->setTemplate('Yireo_AdminSimpleSearchFields::search/field.phtml');
        $block->setField($objectManager->get($fieldClass));

        return (string)preg_replace_callback(
            '/\\\\u([0-9A-Fa-f]{4})/',
            fn (array $match) => mb_chr((int)hexdec($match[1])),
            $block->toHtml()
        );
    }
}
