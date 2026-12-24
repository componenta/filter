<?php

declare(strict_types=1);

namespace Componenta\Filter;

/**
 * Accepts elements whose value is in the allowed values array.
 */
final class InArrayFilter extends AbstractFilter
{
    /** @var array<array-key, mixed> */
    private readonly array $allowed;

    /**
     * @param array<array-key, mixed> $allowed
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        array $allowed,
        private readonly bool $strict = true,
        iterable $iterable = []
    ) {
        $this->allowed = ConfigurationArray::copySlots($allowed);
        parent::__construct($iterable);
    }

    /** @param array<array-key, mixed> $allowed */
    public function withAllowed(array $allowed): static
    {
        return new self($allowed, $this->strict, $this->iterable);
    }

    public function withStrict(bool $strict): static
    {
        return new self($this->allowed, $strict, $this->iterable);
    }

    /** @return array<array-key, mixed> */
    public function getAllowed(): array
    {
        return $this->allowed;
    }

    public function isStrict(): bool
    {
        return $this->strict;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        return ValueComparator::contains($this->allowed, $value, $this->strict);
    }
}
