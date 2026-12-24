<?php

declare(strict_types=1);

namespace Componenta\Filter;

use Componenta\Filter\Internal\MatchesStringList;

/**
 * Accepts files with allowed extensions.
 */
final class FileExtensionFilter extends AbstractFilter
{
    use MatchesStringList;

    /** @var array<array-key, string> */
    private readonly array $allowedExtensions;

    /**
     * @param array<array-key, string> $allowedExtensions
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        array $allowedExtensions,
        private readonly bool $caseSensitive = false,
        iterable $iterable = []
    ) {
        $this->allowedExtensions = StringList::normalize($allowedExtensions, 'allowedExtensions');
        parent::__construct($iterable);
    }

    /** @param array<array-key, string> $allowedExtensions */
    public function withAllowedExtensions(array $allowedExtensions): static
    {
        return new self($allowedExtensions, $this->caseSensitive, $this->iterable);
    }

    public function withCaseSensitive(bool $caseSensitive): static
    {
        return new self($this->allowedExtensions, $caseSensitive, $this->iterable);
    }

    /** @return array<array-key, string> */
    public function getAllowedExtensions(): array
    {
        return $this->allowedExtensions;
    }

    public function isCaseSensitive(): bool
    {
        return $this->caseSensitive;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        $path = StringValue::from($value);

        if ($path === null || str_contains($path, "\0")) {
            return false;
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        if ($extension === '') {
            return false;
        }

        if ($this->index !== null) {
            return isset($this->index['s:' . ($this->caseSensitive ? $extension : strtolower($extension))]);
        }

        return $this->matchesUnindexedList($extension, $this->allowedExtensions, $this->caseSensitive);
    }
}
