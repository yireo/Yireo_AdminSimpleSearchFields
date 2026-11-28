<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Integration\View;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea adminhtml
 */
class ScriptTemplateTest extends TestCase
{
    public function testScriptExposesPreviewUrls(): void
    {
        $block = Bootstrap::getObjectManager()->get(LayoutInterface::class)->createBlock(Template::class);
        $block->setTemplate('Yireo_AdminSimpleSearchFields::script.phtml');
        $html = str_replace(
            ['\\u003A', '\\u002F', '\\u002D'],
            [':', '/', '-'],
            $block->toHtml()
        );

        $this->assertStringContainsString('<script', $html);
        $this->assertStringContainsString('window.yireoAdminSimpleSearchFields', $html);
        foreach (['customer', 'product', 'order'] as $type) {
            $this->assertMatchesRegularExpression(
                '#' . $type . 'LabelAjaxUrl: \'[^\']*/simple_search/preview/' . $type . '/#',
                $html
            );
        }
    }

    public function testBaseHandleAddsScriptBeforeBodyEnd(): void
    {
        $layout = Bootstrap::getObjectManager()->create(LayoutInterface::class);
        $layout->getUpdate()->addHandle('simple_search_base')->load();

        $this->assertMatchesRegularExpression(
            '#<referenceContainer name="before.body.end">\s*<block[^>]+Yireo_AdminSimpleSearchFields::script.phtml#',
            $layout->getUpdate()->asString()
        );
    }
}
