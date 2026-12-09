<?php

declare(strict_types=1);

namespace Componenta\Filter;

use Componenta\Filter\Internal\NumericFilterState;
use Componenta\Number\Divisor;
use Componenta\Number\Exception\InvalidNumberException;
use Componenta\Number\NumericComparator;

/**
 * Accepts elements whose numeric value is a multiple of the divisor.
 *
 * Decimal values are checked exactly first. When an actual PHP float is
 * involved and the exact decimal representation is not divisible, a bounded
 * tolerance is used only to account for binary floating-point noise.
 */
final class MultipleOfFilter extends AbstractFilter
{
    private readonly Divisor $comparison;
    private ?float $restoredDivisorComparison = null;

    public function __construct(
        private readonly int|float|string $divisor,
        iterable $iterable = []
    ) {
        $this->comparison = self::prepareDivisor($divisor);
        parent::__construct($iterable);
    }

    public function withDivisor(int|float|string $divisor): static
    {
        return new self($divisor, $this->iterable);
    }

    public function getDivisor(): int|float|string
    {
        return $this->divisor;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        // Native integer remainder is exact and avoids dispatch on the hot path.
        if (is_int($value) && is_int($this->divisor)) {
            return $value % $this->divisor === 0;
        }

        if ($this->comparison->matches($value)) {
            return true;
        }

        return is_float($value) && is_finite($value) && $this->acceptFloat($value);
    }

    public function __serialize(): array
    {
        return [
            'divisor' => NumericFilterState::encodeBound($this->divisor, $this->restoredDivisorComparison),
            'iterable' => $this->iterable,
        ];
    }

    public function __unserialize(array $state): void
    {
        $iterable = NumericFilterState::readIterable($state);
        [$this->divisor, $this->restoredDivisorComparison] = NumericFilterState::readBound($state, self::class, 'divisor');
        $this->comparison = self::prepareDivisor($this->restoredDivisorComparison ?? $this->divisor);
        parent::__construct($iterable);
    }

    private static function prepareDivisor(int|float|string $divisor): Divisor
    {
        try {
            // Filter's established contract has no automatic numeric-string size limit.
            return new Divisor($divisor, maxInputLength: null);
        } catch (InvalidNumberException) {
            throw new \InvalidArgumentException('Divisor must be a valid non-zero numeric value');
        }
    }

    private function acceptFloat(float $value): bool
    {
        $divisor = (float) $this->divisor;

        if (!is_finite($divisor) || $divisor == 0.0) {
            return false;
        }

        // The tolerance compensates for rounding in the tested float, not
        // for loss of precision when converting an exact configured divisor.
        if (NumericComparator::tryCompareDecimal($divisor, $this->comparison->divisor) !== 0) {
            return false;
        }

        $quotient = $value / $divisor;

        if (!is_finite($quotient)) {
            return false;
        }

        if (abs($quotient) > 9_007_199_254_740_992.0) {
            return false;
        }

        $nearestInteger = round($quotient);

        if ($nearestInteger == 0.0) {
            return false;
        }

        if (($nearestInteger * $divisor) === $value) {
            return true;
        }

        $scaledTolerance = PHP_FLOAT_EPSILON * max(1.0, abs($quotient)) * 8;
        $tolerance = min(1.0e-9, $scaledTolerance);

        return abs($quotient - $nearestInteger) <= $tolerance;
    }
}
