<?php

declare(strict_types=1);

namespace Componenta\Filter;

/** Validates string options and copies their values while preserving array keys. */
final class StringList
{
    private function __construct()
    {
    }

    /**
     * @param array<array-key, mixed> $values
     * @return array<array-key, string>
     */
    public static function normalize(array $values, string $argument): array
    {
        $normalized = [];

        foreach ($values as $key => $value) {
            if (!is_string($value)) {
                throw new \InvalidArgumentException(sprintf(
                    '%s[%s] must be a string, %s given',
                    $argument,
                    $key,
                    get_debug_type($value),
                ));
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }
}
