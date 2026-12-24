<?php

declare(strict_types=1);

namespace Componenta\Filter;

/**
 * Accepts elements that do NOT equal any of the expected values.
 */
final class NotEqualsAnyFilter extends AbstractFilter
{
    /** @var array<array-key, mixed> */
    private readonly array $expected;

    /**
     * @param array<array-key, mixed> $expected
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        array $expected,
        private readonly bool $strict = true,
        iterable $iterable = []
    ) {
        $this->expected = ConfigurationArray::copySlots($expected);
        parent::__construct($iterable);
    }

    /** @param array<array-key, mixed> $expected */
    public function withExpected(array $expected): static
    {
        return new self($expected, $this->strict, $this->iterable);
    }

    public function withStrict(bool $strict): static
    {
        return new self($this->expected, $strict, $this->iterable);
    }

    /** @return array<array-key, mixed> */
    public function getExpected(): array
    {
        return $this->expected;
    }

    public function isStrict(): bool
    {
        return $this->strict;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        return !ValueComparator::contains($this->expected, $value, $this->strict);
    }
}
