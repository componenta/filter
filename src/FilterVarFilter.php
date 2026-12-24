<?php

declare(strict_types=1);

namespace Componenta\Filter;

use Componenta\Filter\Internal\RegexPattern;

/**
 * Accepts elements that pass PHP's filter_var() validation.
 *
 * @phpstan-type FilterOptions int|array{flags?: int, ...}
 */
final class FilterVarFilter extends AbstractFilter
{
    /** @var FilterOptions */
    private readonly array|int $options;

    /**
     * @param array<array-key, mixed>|int $options
     * @param iterable<mixed, mixed> $iterable
     */
    public function __construct(
        private readonly int $filter,
        array|int $options = 0,
        iterable $iterable = []
    ) {
        if (!self::isKnownFilter($filter)) {
            throw new \InvalidArgumentException(sprintf('Unknown filter id: %d', $filter));
        }

        if (is_array($options)) {
            $options = ConfigurationArray::copySlots($options);

            if (is_array($options['options'] ?? null)) {
                $options['options'] = ConfigurationArray::copySlots($options['options']);
            }
        }

        self::assertValidOptions($filter, $options);
        $this->options = $options;
        parent::__construct($iterable);
    }

    public function withFilter(int $filter): static
    {
        return new self($filter, $this->options, $this->iterable);
    }

    /** @param array<array-key, mixed>|int $options */
    public function withOptions(array|int $options): static
    {
        return new self($this->filter, $options, $this->iterable);
    }

    public function getFilter(): int
    {
        return $this->filter;
    }

    /** @return FilterOptions */
    public function getOptions(): array|int
    {
        return $this->options;
    }

    public function accept(mixed $value, string|int|null $key = null): bool
    {
        $options = $this->options;

        if ($this->filter === FILTER_CALLBACK && is_array($options)) {
            $options['flags'] = self::flags($options) & ~FILTER_NULL_ON_FAILURE;
        }

        $defaultFailureSentinel = self::replaceNativeDefault($this->filter, $options);
        $boolean = $this->filter === FILTER_VALIDATE_BOOLEAN;
        $throwOnFailure = self::hasThrowOnFailure(self::flags($options))
            && self::isValidationFilter($this->filter);

        if ($boolean && !$throwOnFailure) {
            if (is_array($options)) {
                $options['flags'] = ($options['flags'] ?? 0) | FILTER_NULL_ON_FAILURE;
            } else {
                $options |= FILTER_NULL_ON_FAILURE;
            }
        }

        $flags = self::flags($options);
        $arrayMode = ($flags & (FILTER_REQUIRE_ARRAY | FILTER_FORCE_ARRAY)) !== 0;
        $isArray = is_array($value);

        if ($isArray) {
            if (!$arrayMode || ($flags & FILTER_REQUIRE_SCALAR) !== 0) {
                return false;
            }
        } elseif (($flags & FILTER_REQUIRE_ARRAY) !== 0) {
            return false;
        }

        // Native array filtering writes through PHP references inside the
        // input array. A predicate must not change caller-owned values.
        // Preserve native scalar conversion and flag semantics, but evaluate
        // each array leaf independently without producing a transformed array.
        if ($arrayMode) {
            $flags &= ~(FILTER_REQUIRE_ARRAY | FILTER_FORCE_ARRAY);

            if (is_array($options)) {
                $options['flags'] = $flags;
            } else {
                $options = $flags;
            }
        }

        $nullOnFailure = self::returnsNullOnFailure($this->filter, $flags);

        try {
            return $isArray
                ? $this->acceptArray($value, $options, $defaultFailureSentinel, $throwOnFailure, $nullOnFailure)
                : $this->acceptScalar($value, $options, $defaultFailureSentinel, $throwOnFailure, $nullOnFailure);
        } catch (\Filter\FilterFailedException) {
            return false;
        }
    }

    /** @param FilterOptions $options */
    private function acceptScalar(
        mixed $value,
        array|int $options,
        ?object $sentinel,
        bool $throwOnFailure,
        bool $nullOnFailure,
    ): bool {
        $result = filter_var($value, $this->filter, $options);

        if ($sentinel !== null && $result === $sentinel) {
            return false;
        }

        if ($throwOnFailure) {
            return true;
        }

        return $nullOnFailure ? $result !== null : $result !== false;
    }

    /**
     * Walk arrays in native depth-first input order without changing their
     * references or recursing through the native filter extension.
     *
     * @param array<array-key, mixed> $values
     * @param FilterOptions $options
     */
    private function acceptArray(
        array $values,
        array|int $options,
        ?object $sentinel,
        bool $throwOnFailure,
        bool $nullOnFailure,
    ): bool {
        // Only batch flags-only numeric and boolean validation. Other filters
        // may depend on runtime configuration, e.g. the default charset.
        if ((is_int($options) || (count($options) === 1 && isset($options['flags'])))
            && in_array($this->filter, [
                FILTER_VALIDATE_INT,
                FILTER_VALIDATE_FLOAT,
                FILTER_VALIDATE_BOOLEAN,
            ], true)
        ) {
            $flatResult = $this->acceptFlatScalars(
                $values,
                self::flags($options),
                $throwOnFailure,
                $nullOnFailure,
            );

            if ($flatResult !== null) {
                return $flatResult;
            }
        }

        $stack = [];
        $activeReferences = [];
        $accepted = true;
        $keys = array_keys($values);
        $position = 0;
        $reference = null;

        while (true) {
            $length = count($keys);

            for (; $position < $length; $position++) {
                $key = $keys[$position];
                $value = $values[$key];

                if (!is_array($value)) {
                    // Preserve every callback invocation and native leaf order.
                    if (!$this->acceptScalar($value, $options, $sentinel, $throwOnFailure, $nullOnFailure)) {
                        $accepted = false;
                    }

                    continue;
                }

                $childReference = \ReflectionReference::fromArrayElement($values, $key)?->getId();

                if ($childReference !== null) {
                    if (isset($activeReferences[$childReference])) {
                        return false;
                    }

                    $activeReferences[$childReference] = true;
                }

                // Only suspend a frame when descending into a nested array.
                $stack[] = [$values, $keys, $position + 1, $reference];
                $values = $value;
                $keys = array_keys($value);
                $position = 0;
                $reference = $childReference;

                continue 2;
            }

            if ($reference !== null) {
                unset($activeReferences[$reference]);
            }

            if ($stack === []) {
                return $accepted;
            }

            [$values, $keys, $position, $reference] = array_pop($stack);
        }
    }

    /**
     * Returns null when a value requires the general nonmutating walker.
     * No references from the original array are passed to filter_var().
     *
     * @param array<array-key, mixed> $values
     */
    private function acceptFlatScalars(
        array $values,
        int $flags,
        bool $throwOnFailure,
        bool $nullOnFailure,
    ): ?bool {
        $detached = [];

        foreach ($values as $value) {
            // PHP 8.5 can warn when converting non-finite floats to strings.
            // A caller's warning handler may change a later referenced slot.
            if (($value !== null && !is_scalar($value))
                || (is_float($value) && !is_finite($value))
            ) {
                return null;
            }

            $detached[] = $value;
        }

        $result = filter_var($detached, $this->filter, $flags | FILTER_REQUIRE_ARRAY);

        return is_array($result)
            && ($throwOnFailure || !in_array($nullOnFailure ? null : false, $result, true));
    }

    private static function isKnownFilter(int $filter): bool
    {
        static $filterIds = null;
        if (!is_array($filterIds)) {
            $filterIds = array_map(filter_id(...), filter_list());
        }

        return in_array($filter, $filterIds, true);
    }

    /**
     * @param array<array-key, mixed>|int $options
     * @phpstan-assert FilterOptions $options
     */
    private static function assertValidFlags(array|int $options): void
    {
        if (is_array($options)
            && array_key_exists('flags', $options)
            && !is_int($options['flags'])
        ) {
            throw new \InvalidArgumentException('filter_var flags must be an integer');
        }
    }

    /**
     * @param array<array-key, mixed>|int $options
     * @phpstan-assert FilterOptions $options
     */
    private static function assertValidOptions(int $filter, array|int $options): void
    {
        self::assertValidFlags($options);
        $flags = self::flags($options);

        if (self::hasThrowOnFailure($flags)
            && ($flags & FILTER_NULL_ON_FAILURE) !== 0
        ) {
            throw new \InvalidArgumentException(
                'FILTER_THROW_ON_FAILURE cannot be combined with FILTER_NULL_ON_FAILURE',
            );
        }

        if ($filter === FILTER_VALIDATE_REGEXP) {
            $regexp = is_array($options)
                && is_array($options['options'] ?? null)
                ? ($options['options']['regexp'] ?? null)
                : null;

            if (!is_string($regexp) || !RegexPattern::isValid($regexp)) {
                throw new \InvalidArgumentException('FILTER_VALIDATE_REGEXP requires a valid regexp option');
            }
        }

        if ($filter === FILTER_CALLBACK) {
            $callback = is_array($options) ? ($options['options'] ?? null) : null;

            if (!is_callable($callback)) {
                throw new \InvalidArgumentException('FILTER_CALLBACK requires a callable option');
            }

            return;
        }

        self::assertNativeOptionsSafe($filter, $options);
    }

    /** @param FilterOptions $options */
    private static function assertNativeOptionsSafe(int $filter, array|int $options): void
    {
        $warning = null;
        set_error_handler(
            static function (int $severity, string $message) use (&$warning): bool {
                $warning ??= $message;

                return true;
            },
            E_WARNING,
        );

        try {
            try {
                self::probeNativeOptions($filter, $options);
            } catch (\Filter\FilterFailedException) {
                // The options are valid; only the representative probe failed validation.
            } catch (\ValueError|\TypeError $exception) {
                throw new \InvalidArgumentException(
                    sprintf('Invalid filter_var options for filter %d', $filter),
                    previous: $exception,
                );
            }
        } finally {
            restore_error_handler();
        }

        if ($warning !== null) {
            throw new \InvalidArgumentException(
                sprintf('Invalid filter_var options for filter %d: %s', $filter, $warning),
            );
        }
    }

    /**
     * @param FilterOptions $options
     * @throws \TypeError|\ValueError For options rejected by the native filter.
     * @throws \Filter\FilterFailedException When the probe itself fails validation.
     */
    private static function probeNativeOptions(int $filter, array|int $options): mixed
    {
        $probe = match ($filter) {
            FILTER_VALIDATE_INT => '0',
            FILTER_VALIDATE_BOOLEAN => 'true',
            FILTER_VALIDATE_FLOAT => '0.0',
            FILTER_VALIDATE_DOMAIN => 'example.com',
            FILTER_VALIDATE_URL => 'https://example.com',
            FILTER_VALIDATE_EMAIL => 'a@example.com',
            FILTER_VALIDATE_IP => '127.0.0.1',
            FILTER_VALIDATE_MAC => '00:00:00:00:00:00',
            default => '',
        };

        if ((self::flags($options) & FILTER_REQUIRE_ARRAY) !== 0) {
            $probe = [$probe];
        }

        return filter_var($probe, $filter, $options);
    }

    /**
     * @param FilterOptions $options
     * @param-out FilterOptions $options
     */
    private static function replaceNativeDefault(int $filter, array|int &$options): ?object
    {
        if ($filter === FILTER_CALLBACK
            || !is_array($options)
            || !is_array($options['options'] ?? null)
            || !array_key_exists('default', $options['options'])
        ) {
            return null;
        }

        $sentinel = new \stdClass();
        $options['options']['default'] = $sentinel;

        return $sentinel;
    }

    /** @param FilterOptions $options */
    private static function flags(array|int $options): int
    {
        return is_int($options) ? $options : ($options['flags'] ?? 0);
    }

    private static function hasThrowOnFailure(int $flags): bool
    {
        if (!defined('FILTER_THROW_ON_FAILURE')) {
            return false;
        }

        /** @var int $throwOnFailure */
        $throwOnFailure = constant('FILTER_THROW_ON_FAILURE');

        return ($flags & $throwOnFailure) !== 0;
    }

    private static function returnsNullOnFailure(int $filter, int $flags): bool
    {
        return ($flags & FILTER_NULL_ON_FAILURE) !== 0
            && $filter !== FILTER_CALLBACK;
    }

    private static function isValidationFilter(int $filter): bool
    {
        return in_array($filter, [
            FILTER_VALIDATE_INT,
            FILTER_VALIDATE_BOOLEAN,
            FILTER_VALIDATE_FLOAT,
            FILTER_VALIDATE_REGEXP,
            FILTER_VALIDATE_DOMAIN,
            FILTER_VALIDATE_URL,
            FILTER_VALIDATE_EMAIL,
            FILTER_VALIDATE_IP,
            FILTER_VALIDATE_MAC,
        ], true);
    }
}
