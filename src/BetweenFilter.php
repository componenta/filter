<?php

declare(strict_types=1);

namespace Componenta\Filter;

use Componenta\Filter\Internal\NumericFilterState;
use Componenta\Filter\Internal\PreparesNumericRange;

/**
 * Accepts elements with numeric value between min and max.
 */
final class BetweenFilter extends AbstractFilter
{
    use PreparesNumericRange;

    /** @param iterable<mixed, mixed> $iterable */
    public function __construct(
        private readonly int|float|string $min,
        private readonly int|float|string $max,
        private readonly bool $inclusive = true,
        iterable $iterable = []
    ) {
        $this->range = self::prepareRange($min, $max, $inclusive);
        parent::__construct($iterable);
    }

    public function withMin(int|float|string $min): static
    {
        return new self($min, $this->max, $this->inclusive, $this->iterable);
    }

    public function withMax(int|float|string $max): static
    {
        return new self($this->min, $max, $this->inclusive, $this->iterable);
    }

    public function withInclusive(bool $inclusive): static
    {
        return new self($this->min, $this->max, $inclusive, $this->iterable);
    }

    public function getMin(): int|float|string
    {
        return $this->min;
    }

    public function getMax(): int|float|string
    {
        return $this->max;
    }

    public function isInclusive(): bool
    {
        return $this->inclusive;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        if (is_int($value) && is_int($this->min) && is_int($this->max)) {
            return $this->inclusive
                ? $value >= $this->min && $value <= $this->max
                : $value > $this->min && $value < $this->max;
        }

        return $this->range?->contains($value) ?? false;
    }

    public function __serialize(): array
    {
        return $this->serializeRange() + ['inclusive' => $this->inclusive];
    }

    /** @param array<array-key, mixed> $state */
    public function __unserialize(array $state): void
    {
        $inclusive = $state['inclusive'] ?? null;
        if (!is_bool($inclusive)) {
            throw new \UnexpectedValueException('Invalid serialized numeric filter inclusivity.');
        }

        $this->__construct(
            NumericFilterState::readBound($state['min'] ?? null),
            NumericFilterState::readBound($state['max'] ?? null),
            $inclusive,
            NumericFilterState::readIterable($state['iterable'] ?? null),
        );
    }
}
