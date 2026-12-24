<?php

declare(strict_types=1);

namespace Componenta\Filter;

/**
 * Applies multiple predicates with AND semantics.
 *
 * @phpstan-consistent-constructor
 */
class ChainableFilter extends AbstractFilter implements FilterableInterface
{
    use Filterable;

    /**
     * @param PredicateInterface|iterable<PredicateInterface> $filters
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        PredicateInterface|iterable $filters = [],
        iterable $iterable = [],
    ) {
        $this->initFilters($filters);
        parent::__construct($iterable);
    }

    public static function create(PredicateInterface ...$filters): static
    {
        return new static($filters);
    }

    /** @param iterable<mixed, mixed> $iterable */
    public static function from(iterable $iterable, PredicateInterface ...$filters): static
    {
        return new static($filters, $iterable);
    }
}
