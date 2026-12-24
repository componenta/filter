<?php

declare(strict_types=1);

use Componenta\Filter\BetweenFilter;
use Componenta\Filter\GreaterThanEqualsFilter;
use Componenta\Filter\GreaterThanFilter;
use Componenta\Filter\LessThanEqualsFilter;
use Componenta\Filter\LessThanFilter;
use Componenta\Filter\MultipleOfFilter;
use Componenta\Filter\RangeFilter;

it('accepts equal open endpoints as an empty filter and can make it inclusive', function (): void {
    $values = ['below' => '0.9999999999999999999', 'point' => '1.000', 'above' => '1.0000000000000000001'];
    $filter = new BetweenFilter('1.0', '10e-1', false, $values);

    expect($filter->toArray(true))->toBe([])
        ->and($filter->withInclusive(true)->toArray(true))->toBe(['point' => '1.000'])
        ->and($filter->toArray(true))->toBe([]);
});

it('rejects records with obsolete property names or a separate comparison value', function (
    string $example,
    string $class,
): void {
    $fixtures = json_decode(
        file_get_contents(__DIR__ . '/Fixtures/numeric-filter-3.0.0-serialized.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    );

    $payload = str_replace('#', "\0", $fixtures[$example]);

    expect(fn () => unserialize($payload, ['allowed_classes' => [$class]]))
        ->toThrow(UnexpectedValueException::class);
})->with([
    'one threshold' => ['threshold', GreaterThanFilter::class],
    'closed range' => ['range', RangeFilter::class],
    'empty open range' => ['open', BetweenFilter::class],
    'rounded threshold' => ['threshold-float', GreaterThanFilter::class],
    'rounded closed range' => ['range-float', RangeFilter::class],
    'rounded open range' => ['open-float', BetweenFilter::class],
    'rounded divisor' => ['multiple-float', MultipleOfFilter::class],
]);

it('round trips a filter with a precise float bound and an iterable', function (
    string $class,
    array $configuration,
    array $expected,
): void {
    $filter = new $class(...$configuration, iterable: ['lo' => '1.233', 'eq' => '1.234', 'hi' => '1.235']);
    $previous = ini_set('serialize_precision', '3');

    try {
        $restored = unserialize(serialize($filter), ['allowed_classes' => [$class]]);

        expect(array_keys($restored->toArray(true)))->toBe($expected);
    } finally {
        if ($previous !== false) {
            ini_set('serialize_precision', $previous);
        }
    }
})->with([
    'greater than' => [GreaterThanFilter::class, [1.234], ['hi']],
    'greater than or equal' => [GreaterThanEqualsFilter::class, [1.234], ['eq', 'hi']],
    'less than' => [LessThanFilter::class, [1.234], ['lo']],
    'less than or equal' => [LessThanEqualsFilter::class, [1.234], ['lo', 'eq']],
    'range' => [RangeFilter::class, [1.234, 1.235], ['eq', 'hi']],
    'between' => [BetweenFilter::class, [1.233, 1.235, false], ['eq']],
]);

it('round trips a multiple-of filter with a precise float divisor and iterable', function (): void {
    $filter = new MultipleOfFilter(1.234, ['exact' => '2.468', 'fraction' => '2.46', 'zero' => '0']);
    $previous = ini_set('serialize_precision', '3');

    try {
        $restored = unserialize(serialize($filter), ['allowed_classes' => [MultipleOfFilter::class]]);

        expect($restored->getDivisor())->toBe(1.234)
            ->and($restored->toArray(true))->toBe(['exact' => '2.468', 'zero' => '0']);
    } finally {
        if ($previous !== false) {
            ini_set('serialize_precision', $previous);
        }
    }
});

it('rejects malformed serialized multiple-of configuration through the PHP restoration path', function (
    array $state,
    string $exception,
): void {
    // Let PHP encode state entries, and let PHP invoke the actual restoration
    // hook. No reflection or manually initialized object is involved.
    $class = MultipleOfFilter::class;
    $serialized = serialize($state);
    $entries = substr($serialized, strpos($serialized, '{') + 1, -1);
    $payload = sprintf('O:%d:"%s":%d:{%s}', strlen($class), $class, count($state), $entries);

    expect(fn () => unserialize($payload, ['allowed_classes' => [$class]]))->toThrow($exception);
})->with([
    'missing iterable' => [['divisor' => 3], UnexpectedValueException::class],
    'invalid iterable' => [['iterable' => 1, 'divisor' => 3], UnexpectedValueException::class],
    'missing divisor' => [['iterable' => []], UnexpectedValueException::class],
    'invalid divisor type' => [['iterable' => [], 'divisor' => true], UnexpectedValueException::class],
    'missing float bits' => [['iterable' => [], 'divisor' => []], UnexpectedValueException::class],
    'non-string float bits' => [['iterable' => [], 'divisor' => ['float' => 1]], UnexpectedValueException::class],
    'short float bits' => [['iterable' => [], 'divisor' => ['float' => '3ff000000000000']], UnexpectedValueException::class],
    'long float bits' => [['iterable' => [], 'divisor' => ['float' => '3ff00000000000000']], UnexpectedValueException::class],
    'invalid hexadecimal bits' => [['iterable' => [], 'divisor' => ['float' => '3ff000000000000z']], UnexpectedValueException::class],
    'untagged float' => [['iterable' => [], 'divisor' => 1.25], UnexpectedValueException::class],
    'conflicting divisor' => [['iterable' => [], 'divisor' => [
        'float' => '0000000000000000', 'comparison' => '3ff0000000000000',
    ]], UnexpectedValueException::class],
    'invalid comparison bits' => [['iterable' => [], 'divisor' => ['float' => '3ff0000000000000', 'comparison' => 'bad']], UnexpectedValueException::class],
    'zero divisor' => [['iterable' => [], 'divisor' => 0], InvalidArgumentException::class],
    'infinite divisor' => [['iterable' => [], 'divisor' => ['float' => '7ff0000000000000']], InvalidArgumentException::class],
]);

it('round trips exact native and decimal-string filter configuration without narrowing', function (
    string $class,
    array $configuration,
    array $values,
    array $expected,
    array $getters,
): void {
    $filter = new $class(...$configuration, iterable: $values);
    $previous = ini_get('serialize_precision');
    try {
        ini_set('serialize_precision', '3');
        $restored = unserialize(serialize($filter), ['allowed_classes' => [$class]]);
        expect($restored->toArray(true))->toBe($expected);
        foreach ($getters as $getter => $value) {
            expect($restored->$getter())->toBe($value);
        }
    } finally {
        ini_set('serialize_precision', (string) $previous);
    }
})->with([
    'integer threshold' => [GreaterThanFilter::class, [2], ['lo' => 1, 'eq' => 2, 'hi' => 3],
        ['hi' => 3], ['getThreshold' => 2]],
    'exact decimal threshold' => [GreaterThanFilter::class, ['1.0000000000000000001'],
        ['lo' => '1', 'eq' => '1.0000000000000000001', 'hi' => '1.0000000000000000002'],
        ['hi' => '1.0000000000000000002'], ['getThreshold' => '1.0000000000000000001']],
    'mixed range' => [RangeFilter::class, [2, '3.0000000000000000001'],
        ['lo' => 1, 'eq' => 2, 'hi' => '3.0000000000000000001', 'outside' => '3.0000000000000000002'],
        ['eq' => 2, 'hi' => '3.0000000000000000001'], ['getMin' => 2, 'getMax' => '3.0000000000000000001']],
    'integer divisor' => [MultipleOfFilter::class, [3], ['multiple' => 6, 'fraction' => 7, 'zero' => 0],
        ['multiple' => 6, 'zero' => 0], ['getDivisor' => 3]],
    'exact decimal divisor' => [MultipleOfFilter::class, ['0.0000000000000000003'],
        ['multiple' => '0.0000000000000000006', 'fraction' => '0.0000000000000000007'],
        ['multiple' => '0.0000000000000000006'], ['getDivisor' => '0.0000000000000000003']],
]);
