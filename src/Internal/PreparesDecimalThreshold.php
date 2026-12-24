<?php

declare(strict_types=1);

namespace Componenta\Filter\Internal;

use Componenta\Number\DecimalThreshold;
use Componenta\Number\Exception\InvalidNumberException;
use Componenta\Number\NumericEncoding;
use InvalidArgumentException;

/** @internal */
trait PreparesDecimalThreshold
{
    private readonly DecimalThreshold $comparison;

    private static function prepareThreshold(int|float|string $threshold): DecimalThreshold
    {
        try {
            return new DecimalThreshold($threshold);
        } catch (InvalidNumberException) {
            throw new InvalidArgumentException('Threshold must be a valid numeric value');
        }
    }

    /** @return array{threshold: int|string|array{float: string}, iterable: iterable<mixed, mixed>} */
    public function __serialize(): array
    {
        return [
            'threshold' => NumericEncoding::encode($this->threshold),
            'iterable' => $this->iterable,
        ];
    }

    /** @param array<array-key, mixed> $state */
    public function __unserialize(array $state): void
    {
        $this->__construct(
            NumericFilterState::readBound($state['threshold'] ?? null),
            NumericFilterState::readIterable($state['iterable'] ?? null),
        );
    }
}
