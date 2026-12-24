<?php

declare(strict_types=1);

namespace Componenta\Filter;

/**
 * Base implementation for iterable collection filters and operators.
 */
abstract class AbstractCollectionFilter implements CollectionFilterInterface
{
    /** @param iterable<mixed, mixed> $iterable */
    public function __construct(
        protected iterable $iterable = []
    ) {
    }

    /** @param iterable<mixed, mixed> $iterable */
    public function withIterable(iterable $iterable): static
    {
        $copy = clone $this;
        $copy->iterable = $iterable;

        return $copy;
    }

    public function toArray(bool $preserveKeys = false): array
    {
        return CollectionArray::from($this->getIterator(), $preserveKeys);
    }
}
