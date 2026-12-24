<?php

declare(strict_types=1);

namespace Componenta\Filter;

/**
 * Accepts elements whose key is in the allowed keys array.
 */
final class KeyInFilter extends AbstractFilter
{
    /** @var array<array-key, int|string|null> */
    private readonly array $allowedKeys;
    /** @var array<string, true> */
    private readonly array $index;

    /**
     * @param array<array-key, int|string|null> $allowedKeys
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        array $allowedKeys,
        iterable $iterable = []
    ) {
        $this->allowedKeys = KeyList::normalize($allowedKeys, 'allowedKeys');
        $index = [];

        foreach ($this->allowedKeys as $value) {
            $index[KeyList::indexKey($value)] = true;
        }

        $this->index = $index;
        parent::__construct($iterable);
    }

    /** @param array<array-key, int|string|null> $allowedKeys */
    public function withAllowedKeys(array $allowedKeys): static
    {
        return new self($allowedKeys, $this->iterable);
    }

    /** @return array<array-key, int|string|null> */
    public function getAllowedKeys(): array
    {
        return $this->allowedKeys;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        return isset($this->index[KeyList::indexKey($key)]);
    }
}
