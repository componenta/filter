<?php

declare(strict_types=1);

namespace Componenta\Filter\Internal;

/** @internal */
trait MatchesStringList
{
    /** @var array<string, true>|null */
    private ?array $index = null;
    private bool $compared = false;

    /** @param array<array-key, string> $allowed */
    private function matchesUnindexedList(string $value, array $allowed, bool $caseSensitive): bool
    {
        // Scan once and build the index only if this filter is reused.
        if (!$this->compared) {
            $this->compared = true;

            if ($caseSensitive) {
                return in_array($value, $allowed, true);
            }

            foreach ($allowed as $candidate) {
                if (strcasecmp($candidate, $value) === 0) {
                    return true;
                }
            }

            return false;
        }

        $index = [];
        foreach ($allowed as $candidate) {
            $index['s:' . ($caseSensitive ? $candidate : strtolower($candidate))] = true;
        }

        $this->index = $index;

        return isset($this->index['s:' . ($caseSensitive ? $value : strtolower($value))]);
    }
}
