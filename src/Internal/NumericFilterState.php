<?php

declare(strict_types=1);

namespace Componenta\Filter\Internal;

use UnexpectedValueException;

/** @internal */
final class NumericFilterState
{
    /** @return int|string|array{float: string, comparison?: string} */
    public static function encodeBound(int|float|string $bound, ?float $comparison = null): int|string|array
    {
        if (!is_float($bound)) {
            return $bound;
        }

        $state = ['float' => bin2hex(pack('E', $bound))];
        if ($comparison !== null) {
            $state['comparison'] = bin2hex(pack('E', $comparison));
        }
        return $state;
    }

    /** @return array{int|float|string, ?float} */
    public static function readBound(array $state, string $class, string $key): array
    {
        $prefix = "\0{$class}\0";
        $bound = $state[$key] ?? $state[$prefix . $key] ?? null;
        if (is_int($bound) || is_string($bound)) {
            return [$bound, null];
        }
        if (is_float($bound)) {
            $normalized = $state[$prefix . 'normalized' . ucfirst($key)] ?? null;
            return [$bound, self::legacyFloatComparison($normalized, $bound)];
        }
        if (!is_array($bound)) {
            throw new UnexpectedValueException('Invalid serialized numeric filter bound.');
        }

        return [
            self::decodeFloat($bound['float'] ?? null),
            isset($bound['comparison']) ? self::decodeFloat($bound['comparison']) : null,
        ];
    }

    public static function readIterable(array $state): iterable
    {
        $iterable = $state['iterable'] ?? $state["\0*\0iterable"] ?? null;
        if (!is_iterable($iterable)) {
            throw new UnexpectedValueException('Invalid serialized numeric filter iterable.');
        }
        return $iterable;
    }

    private static function decodeFloat(mixed $bits): float
    {
        if (!is_string($bits) || strlen($bits) !== 16 || !ctype_xdigit($bits)) {
            throw new UnexpectedValueException('Invalid serialized numeric filter bound.');
        }

        return unpack('E', hex2bin($bits))[1];
    }

    private static function legacyFloatComparison(mixed $normalized, float $bound): ?float
    {
        if ($normalized === null) {
            return null;
        }

        // Filter 3.0 can store a rounded float alongside its exact decimal cache.
        if (!is_array($normalized) || !is_int($normalized[0] ?? null)
            || !is_string($normalized[1] ?? null) || !ctype_digit($normalized[1])
            || !is_int($normalized[3][0] ?? null)
            || !is_string($normalized[3][1] ?? null) || !ctype_digit($normalized[3][1])) {
            throw new UnexpectedValueException('Invalid serialized numeric filter comparison.');
        }

        [$sign, $digits, , [$scaleSign, $scale]] = $normalized;
        $reference = (float) (($sign < 0 ? '-' : '') . $digits . ($scaleSign < 0 ? 'e-' : 'e') . $scale);

        return $reference === $bound ? null : $reference;
    }
}
