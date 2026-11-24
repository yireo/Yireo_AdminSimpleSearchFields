<?php
declare(strict_types=1);

namespace Yireo\AdminSimpleSearchFields\Request;

class ElementId
{
    public static function sanitize(mixed $value): string
    {
        if (!is_string($value) || preg_match('/^[A-Za-z0-9_.\[\]-]{1,64}$/D', $value) !== 1) {
            return '';
        }

        return $value;
    }
}
