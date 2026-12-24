<?php

declare(strict_types=1);

namespace Componenta\Filter;

/**
 * Accepts elements that are instances of any of the specified classes.
 */
final class InstanceofAnyFilter extends AbstractFilter
{
    /** @var array<array-key, string> */
    private readonly array $classNames;

    /**
     * @param array<array-key, string> $classNames
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        array $classNames,
        iterable $iterable = []
    ) {
        $this->classNames = StringList::normalize($classNames, 'classNames');
        parent::__construct($iterable);
    }

    /** @param array<array-key, string> $classNames */
    public function withClassNames(array $classNames): static
    {
        return new self($classNames, $this->iterable);
    }

    /** @return array<array-key, string> */
    public function getClassNames(): array
    {
        return $this->classNames;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        foreach ($this->classNames as $className) {
            if ($value instanceof $className) {
                return true;
            }
        }

        return false;
    }
}
