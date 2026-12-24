<?php

declare(strict_types=1);

namespace Componenta\Filter\Internal;

/** @internal */
final class RegexPattern
{
    private function __construct() {}

    // A runtime match limit on the empty subject is not a pattern compilation error.
    public static function isValid(string $pattern): bool
    {
        $compileWarning = false;
        set_error_handler(
            static function () use (&$compileWarning): bool {
                $compileWarning = true;
                return true;
            },
            E_WARNING,
        );

        try {
            preg_match($pattern, '');

            return !$compileWarning;
        } finally {
            restore_error_handler();
        }
    }
}
