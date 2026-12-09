<?php

declare(strict_types=1);

namespace Componenta\Filter;

use Componenta\Filter\Internal\NumericFilterState;
use Componenta\Number\Divisor;
use Componenta\Number\Exception\InvalidNumberException;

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

        // Legacy low-precision serialized divisors can have a public value
        // different from the restored exact comparison. Their native fallback
        // was ineligible because conversion did not retain the exact divisor.
        if ($this->restoredDivisorComparison !== null && $this->restoredDivisorComparison !== $this->divisor) {
            return $this->comparison->matches($value);
        }

        return $this->comparison->matchesApproximately($value, useRoundedQuotient: true);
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
}
