<?php

declare(strict_types=1);

namespace Componenta\Filter\Internal;

use Componenta\Number\Exception\InvalidNumberException;
use Componenta\Number\NumericComparator;
use Componenta\Number\NumericRange;
use InvalidArgumentException;

/** @internal */
trait PreparesNumericRange
{
    private readonly ?NumericRange $range;
    private ?float $restoredMinComparison = null;
    private ?float $restoredMaxComparison = null;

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

    private function serializeRange(): array
    {
        return [
            'min' => NumericFilterState::encodeBound($this->min, $this->restoredMinComparison),
            'max' => NumericFilterState::encodeBound($this->max, $this->restoredMaxComparison),
            'iterable' => $this->iterable,
        ];
    }

    private function restoreRange(array $state, bool $inclusive = true): void
    {
        $iterable = NumericFilterState::readIterable($state);
        [$this->min, $this->restoredMinComparison] = NumericFilterState::readBound($state, self::class, 'min');
        [$this->max, $this->restoredMaxComparison] = NumericFilterState::readBound($state, self::class, 'max');
        $this->range = self::prepareRange(
            $this->restoredMinComparison ?? $this->min,
            $this->restoredMaxComparison ?? $this->max,
            $inclusive,
        );
        parent::__construct($iterable);
    }
}
