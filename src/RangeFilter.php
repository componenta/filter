<?php

declare(strict_types=1);

namespace Componenta\Filter;

use Componenta\Filter\Internal\PreparesNumericRange;

/**
 * Accepts elements with numeric value within an inclusive range [min, max].
 */
final class RangeFilter extends AbstractFilter
{
    use PreparesNumericRange;

    public function __construct(
        private readonly int|float|string $min,
        private readonly int|float|string $max,
        iterable $iterable = []
    ) {
        $this->range = self::prepareRange($min, $max);
        parent::__construct($iterable);
    }

    public function withMin(int|float|string $min): static
    {
        return new self($min, $this->max, $this->iterable);
    }

    public function withMax(int|float|string $max): static
    {
        return new self($this->min, $max, $this->iterable);
    }

    public function getMin(): int|float|string
    {
        return $this->min;
    }

    public function getMax(): int|float|string
    {
        return $this->max;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        if (is_int($value) && is_int($this->min) && is_int($this->max)) {
            return $value >= $this->min && $value <= $this->max;
        }

        return $this->range?->contains($value) ?? false;
    }

    public function __serialize(): array
    {
        return $this->serializeRange();
    }

    public function __unserialize(array $state): void
    {
        $this->restoreRange($state);
    }
}
