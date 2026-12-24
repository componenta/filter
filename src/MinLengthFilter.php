<?php

declare(strict_types=1);

namespace Componenta\Filter;

/**
 * Accepts elements whose string length is at least the minimum.
 */
final class MinLengthFilter extends AbstractFilter
{
    /** @param iterable<mixed, mixed> $iterable */
    public function __construct(
        private readonly int $minLength,
        iterable $iterable = []
    ) {
        if ($minLength < 0) {
            throw new \InvalidArgumentException('Minimum length must be non-negative');
        }

        parent::__construct($iterable);
    }

    public function withMinLength(int $minLength): static
    {
        return new self($minLength, $this->iterable);
    }

    public function getMinLength(): int
    {
        return $this->minLength;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        $stringValue = StringValue::from($value);

        return $stringValue !== null && strlen($stringValue) >= $this->minLength;
    }
}
