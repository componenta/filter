<?php

declare(strict_types=1);

namespace Componenta\Filter\Internal;

use Componenta\Number\Exception\InvalidNumberException;
use Componenta\Number\NumericComparator;
use Componenta\Number\NumericEncoding;
use Componenta\Number\NumericRange;
use InvalidArgumentException;

/** @internal */
trait PreparesNumericRange
{
    private readonly ?NumericRange $range;

    private static function prepareRange(
        int|float|string $min,
        int|float|string $max,
        bool $inclusive = true,
    ): ?NumericRange {
        try {
            return new NumericRange($min, $max, $inclusive, $inclusive);
        } catch (InvalidNumberException) {
            // An open interval with equal endpoints is a valid, empty filter.
            if (!$inclusive && NumericComparator::tryCompareDecimal($min, $max) === 0) {
                return null;
            }

            throw new InvalidArgumentException('Bounds must be valid numeric values and min must not exceed max');
        }
    }

    /** @return array{min: int|string|array{float: string}, max: int|string|array{float: string}, iterable: iterable<mixed, mixed>} */
    private function serializeRange(): array
    {
        return [
            'min' => NumericEncoding::encode($this->min),
            'max' => NumericEncoding::encode($this->max),
            'iterable' => $this->iterable,
        ];
    }
}
