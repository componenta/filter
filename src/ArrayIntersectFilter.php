<?php

declare(strict_types=1);

namespace Componenta\Filter;

/**
 * Accepts array elements that have at least one value from the allowed list.
 */
final class ArrayIntersectFilter extends AbstractFilter
{
    /** @var array<array-key, mixed> */
    private readonly array $allowed;
    /** @var array<string, true>|null */
    private readonly ?array $scalarIndex;

    /**
     * @param array<array-key, mixed> $allowed
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        array $allowed,
        iterable $iterable = []
    ) {
        $this->allowed = ConfigurationArray::copySlots($allowed);
        $this->scalarIndex = ArrayValueComparator::prepareScalarIndex($this->allowed);
        parent::__construct($iterable);
    }

    /** @param array<array-key, mixed> $allowed */
    public function withAllowed(array $allowed): static
    {
        return new self($allowed, $this->iterable);
    }

    /** @return array<array-key, mixed> */
    public function getAllowed(): array
    {
        return $this->allowed;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $item) {
            if (ArrayValueComparator::contains($this->allowed, $item, $this->scalarIndex)) {
                return true;
            }
        }

        return false;
    }
}
