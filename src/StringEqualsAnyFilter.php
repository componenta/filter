<?php

declare(strict_types=1);

namespace Componenta\Filter;

use Componenta\Filter\Internal\MatchesStringList;

/**
 * Accepts elements whose string value equals any of the allowed strings.
 */
final class StringEqualsAnyFilter extends AbstractFilter
{
    use MatchesStringList;

    /** @var array<array-key, string> */
    private readonly array $allowed;

    /**
     * @param array<array-key, string> $allowed
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        array $allowed,
        private readonly bool $caseSensitive = true,
        iterable $iterable = []
    ) {
        $this->allowed = StringList::normalize($allowed, 'allowed');
        parent::__construct($iterable);
    }

    /** @param array<array-key, string> $allowed */
    public function withAllowed(array $allowed): static
    {
        return new self($allowed, $this->caseSensitive, $this->iterable);
    }

    public function withCaseSensitive(bool $caseSensitive): static
    {
        return new self($this->allowed, $caseSensitive, $this->iterable);
    }

    /** @return array<array-key, string> */
    public function getAllowed(): array
    {
        return $this->allowed;
    }

    public function isCaseSensitive(): bool
    {
        return $this->caseSensitive;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        $stringValue = StringValue::from($value);

        if ($stringValue === null) {
            return false;
        }

        if ($this->index !== null) {
            return isset($this->index['s:' . ($this->caseSensitive ? $stringValue : strtolower($stringValue))]);
        }

        return $this->matchesUnindexedList($stringValue, $this->allowed, $this->caseSensitive);
    }
}
