<?php

declare(strict_types=1);

namespace Componenta\Filter;

/**
 * Accepts elements based on a user-provided callback.
 */
final class CallbackFilter extends AbstractFilter
{
    /** @var \Closure(mixed, string|int|null): bool */
    private readonly \Closure $callback;

    /**
     * @param callable(mixed, string|int|null): bool $callback
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        callable $callback,
        iterable $iterable = []
    ) {
        $this->callback = \Closure::fromCallable($callback);
        parent::__construct($iterable);
    }

    /**
     * @param callable(mixed, string|int|null): bool $callback
     */
    public function withCallback(callable $callback): static
    {
        return new self($callback, $this->iterable);
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        return ($this->callback)($value, $key);
    }
}
