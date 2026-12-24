<?php

declare(strict_types=1);

namespace Componenta\Filter;

use Componenta\Filter\Internal\NumericFilterState;
use Componenta\Number\Divisor;
use Componenta\Number\Exception\InvalidNumberException;
use Componenta\Number\NumericEncoding;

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

    /** @param iterable<mixed, mixed> $iterable */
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

        return $this->comparison->matchesApproximately($value, useRoundedQuotient: true);
    }

    public function __serialize(): array
    {
        return [
            'divisor' => NumericEncoding::encode($this->divisor),
            'iterable' => $this->iterable,
        ];
    }

    /** @param array<array-key, mixed> $state */
    public function __unserialize(array $state): void
    {
        $this->__construct(
            NumericFilterState::readBound($state['divisor'] ?? null),
            NumericFilterState::readIterable($state['iterable'] ?? null),
        );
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
