<?php

declare(strict_types=1);

namespace Componenta\Filter\Internal;

use Componenta\Number\Exception\InvalidNumberException;
use Componenta\Number\NumericEncoding;
use UnexpectedValueException;

/** @internal */
final class NumericFilterState
{
    private function __construct() {}

    public static function readBound(mixed $value): int|float|string
    {
        try {
            return NumericEncoding::decode($value);
        } catch (InvalidNumberException $error) {
            throw new UnexpectedValueException('Invalid serialized numeric filter bound.', previous: $error);
        }
    }

    /** @return iterable<mixed, mixed> */
    public static function readIterable(mixed $value): iterable
    {
        if (!is_iterable($value)) {
            throw new UnexpectedValueException('Invalid serialized numeric filter iterable.');
        }

        return $value;
    }
}
