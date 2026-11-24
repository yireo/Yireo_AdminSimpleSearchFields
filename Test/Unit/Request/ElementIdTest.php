<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Test\Unit\Request;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\AdminSimpleSearchFields\Request\ElementId;

class ElementIdTest extends TestCase
{
    #[DataProvider('getValidValues')]
    public function testValidValueIsKept(string $value): void
    {
        $this->assertSame($value, ElementId::sanitize($value));
    }

    public static function getValidValues(): array
    {
        return [['customer_id'], ['product-id-search-modal'], ['A1'], ['general[customer_id]'], ['a.b'], [str_repeat('a', 64)]];
    }

    #[DataProvider('getInvalidValues')]
    public function testInvalidValueIsEmptied(mixed $value): void
    {
        $this->assertSame('', ElementId::sanitize($value));
    }

    public static function getInvalidValues(): array
    {
        return [
            [null],
            [''],
            [['customer_id']],
            [123],
            ["foo'bar"],
            ['foo bar'],
            ['<script>'],
            ["foo\n"],
            [str_repeat('a', 65)],
        ];
    }
}
