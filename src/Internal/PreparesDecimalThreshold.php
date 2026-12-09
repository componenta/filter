<?php

declare(strict_types=1);

namespace Componenta\Filter\Internal;

use Componenta\Number\DecimalThreshold;
use Componenta\Number\Exception\InvalidNumberException;
use InvalidArgumentException;

/** @internal */
trait PreparesDecimalThreshold
{
    private readonly DecimalThreshold $comparison;
    private ?float $restoredThresholdComparison = null;

    private static function prepareThreshold(int|float|string $threshold): DecimalThreshold
    {
        try {
            return new DecimalThreshold($threshold);
        } catch (InvalidNumberException) {
            throw new InvalidArgumentException('Threshold must be a valid numeric value');
        }
    }

    public function __serialize(): array
    {
        return [
            'threshold' => NumericFilterState::encodeBound($this->threshold, $this->restoredThresholdComparison),
            'iterable' => $this->iterable,
        ];
    }

    public function __unserialize(array $state): void
    {
        $iterable = NumericFilterState::readIterable($state);
        [$this->threshold, $this->restoredThresholdComparison] =
            NumericFilterState::readBound($state, self::class, 'threshold');
        $this->comparison = self::prepareThreshold($this->restoredThresholdComparison ?? $this->threshold);
        parent::__construct($iterable);
    }
}
