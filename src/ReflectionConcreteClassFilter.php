<?php

declare(strict_types=1);

namespace Componenta\Filter;

/**
 * Accepts ReflectionClass elements whose concrete class name is in the allowed list.
 */
final class ReflectionConcreteClassFilter extends AbstractFilter
{
    /** @var array<array-key, string> */
    private readonly array $allowedClassNames;

    /**
     * @param array<array-key, string> $allowedClassNames
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        array $allowedClassNames,
        iterable $iterable = []
    ) {
        $this->allowedClassNames = StringList::normalize($allowedClassNames, 'allowedClassNames');
        parent::__construct($iterable);
    }

    /** @param array<array-key, string> $allowedClassNames */
    public function withAllowedClassNames(array $allowedClassNames): static
    {
        return new self($allowedClassNames, $this->iterable);
    }

    /** @return array<array-key, string> */
    public function getAllowedClassNames(): array
    {
        return $this->allowedClassNames;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        return $value instanceof \ReflectionClass
            && ConcreteClassName::contains($this->allowedClassNames, $value->getName());
    }
}
