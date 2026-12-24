<?php

declare(strict_types=1);

namespace Componenta\Filter;

use Componenta\Filter\Internal\PreparesDecimalThreshold;

/**
 * Accepts elements with numeric value greater than or equal to the threshold.
 */
final class GreaterThanEqualsFilter extends AbstractFilter
{
    use PreparesDecimalThreshold;

    /** @param iterable<mixed, mixed> $iterable */
    public function __construct(
        private readonly int|float|string $threshold,
        iterable $iterable = []
    ) {
        $this->comparison = self::prepareThreshold($threshold);
        parent::__construct($iterable);
    }

    public function withThreshold(int|float|string $threshold): static
    {
        return new self($threshold, $this->iterable);
    }

    public function getThreshold(): int|float|string
    {
        return $this->threshold;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        if (is_int($value) && is_int($this->threshold)) {
            return $value >= $this->threshold;
        }

        $order = $this->comparison->compare($value);

        return $order !== null && $order >= 0;
    }
}
