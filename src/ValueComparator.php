<?php

declare(strict_types=1);

namespace Componenta\Filter;

/** @internal */
final class ValueComparator
{
    private function __construct()
    {
    }

    public static function equals(mixed $left, mixed $right, bool $strict = true): bool
    {
        try {
            return $strict ? $left === $right : $left == $right;
        } catch (\Error) { // @phpstan-ignore catch.neverThrown (Comparing recursive arrays can throw Error.)
            return false;
        }
    }

    /** @param array<array-key, mixed> $values */
    public static function contains(array $values, mixed $needle, bool $strict = true): bool
    {
        // Compare arrays individually so recursive values can be skipped on Error.
        if ($strict && !is_array($needle)) {
            return in_array($needle, $values, true);
        }

        foreach ($values as $candidate) {
            if (self::equals($needle, $candidate, $strict)) {
                return true;
            }
        }

        return false;
    }
}
