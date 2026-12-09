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

it('restores numeric filters serialized by Filter 3.0.0', function (
    string $example,
    string $class,
    array $expected,
): void {
    $fixtures = json_decode(
        file_get_contents(__DIR__ . '/Fixtures/numeric-filter-3.0.0-serialized.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    );
    $payload = str_replace('#', "\0", $fixtures[$example]);
    $filter = unserialize($payload, ['allowed_classes' => [$class]]);

    expect($filter)->toBeInstanceOf($class)
        ->and($filter->toArray(true))->toBe($expected);
})->with([
    'one threshold' => ['threshold', GreaterThanFilter::class, ['hi' => '9.5001']],
    'closed range' => ['range', RangeFilter::class, ['lo' => '9.4', 'eq' => '9.5']],
    'empty open range' => ['open', BetweenFilter::class, []],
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

it('preserves the comparison and public bound of a previous record serialized at low precision', function (
    string $example,
    string $class,
    string $boundGetter,
    array $expected,
): void {
    $fixtures = json_decode(
        file_get_contents(__DIR__ . '/Fixtures/numeric-filter-3.0.0-serialized.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    );
    $allowed = ['allowed_classes' => [$class]];
    $legacy = unserialize(str_replace('#', "\0", $fixtures[$example]), $allowed);
    $reserialized = unserialize(serialize($legacy), $allowed);

    expect($legacy->$boundGetter())->toBe(1.23)
        ->and($legacy->toArray(true))->toBe($expected)
        ->and($reserialized->$boundGetter())->toBe(1.23)
        ->and($reserialized->toArray(true))->toBe($expected);
})->with([
    'one threshold' => ['threshold-float', GreaterThanFilter::class, 'getThreshold', ['hi' => '1.235', 'end' => '1.236']],
    'closed range' => ['range-float', RangeFilter::class, 'getMin', ['eq' => '1.234', 'hi' => '1.235']],
    'open range' => ['open-float', BetweenFilter::class, 'getMin', ['eq' => '1.234', 'hi' => '1.235']],
]);

it('restores a multiple-of filter from the legacy serialized divisor cache', function (): void {
    $fixtures = json_decode(
        file_get_contents(__DIR__ . '/Fixtures/numeric-filter-3.0.0-serialized.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    );
    $allowed = ['allowed_classes' => [MultipleOfFilter::class]];
    $legacy = unserialize(str_replace('#', "\0", $fixtures['multiple-float']), $allowed);
    $reserialized = unserialize(serialize($legacy), $allowed);
    $expected = ['exact' => '2.468', 'zero' => '0'];

    expect($legacy)->toBeInstanceOf(MultipleOfFilter::class)
        ->and($legacy->getDivisor())->toBe(1.23)
        ->and($legacy->toArray(true))->toBe($expected)
        ->and($legacy->accept(2.4680000000000004))->toBeFalse()
        ->and($reserialized->getDivisor())->toBe(1.23)
        ->and($reserialized->toArray(true))->toBe($expected)
        ->and($reserialized->accept(2.4680000000000004))->toBeFalse()
        ->and((new MultipleOfFilter(1.234))->accept(2.4680000000000004))->toBeTrue();
});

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
    'invalid comparison bits' => [['iterable' => [], 'divisor' => ['float' => '3ff0000000000000', 'comparison' => 'bad']], UnexpectedValueException::class],
    'zero divisor' => [['iterable' => [], 'divisor' => 0], InvalidArgumentException::class],
    'infinite divisor' => [['iterable' => [], 'divisor' => ['float' => '7ff0000000000000']], InvalidArgumentException::class],
]);

/** Restore a synthetic legacy threshold payload, not a fixture claimed to be generated by a release. */
function restoreLegacyThreshold(float $bound, mixed $normalized): GreaterThanFilter
{
    $class = GreaterThanFilter::class;
    $state = [
        "\0*\0iterable" => [],
        "\0$class\0threshold" => $bound,
        "\0$class\0normalizedThreshold" => $normalized,
    ];
    $serialized = serialize($state);
    $entries = substr($serialized, strpos($serialized, '{') + 1, -1);

    return unserialize(
        sprintf('O:%d:"%s":%d:{%s}', strlen($class), $class, count($state), $entries),
        ['allowed_classes' => [$class]],
    );
}

it('restores a signed or scaled legacy decimal threshold and retains its exact comparison after reserialization', function (
    float $bound,
    array $normalized,
    string $below,
    string $equal,
    string $above,
): void {
    $filter = restoreLegacyThreshold($bound, $normalized);
    $copy = unserialize(serialize($filter), ['allowed_classes' => [GreaterThanFilter::class]]);

    foreach ([$filter, $copy] as $restored) {
        expect($restored->getThreshold())->toBe($bound)
            ->and($restored->accept($below))->toBeFalse()
            ->and($restored->accept($equal))->toBeFalse()
            ->and($restored->accept($above))->toBeTrue();
    }
})->with([
    'negative sign and negative scale' => [-1.23, [-1, '1234', [1, '1'], [-1, '3']], '-1.235', '-1.234', '-1.233'],
    'positive scale' => [1.23e20, [1, '1234', [1, '21'], [1, '17']], '123399999999999999999', '123400000000000000000', '123400000000000000001'],
]);

it('rejects malformed comparison data in a serialized legacy threshold', function (mixed $normalized): void {
    expect(fn () => restoreLegacyThreshold(1.23, $normalized))->toThrow(UnexpectedValueException::class);
})->with([
    'not an array' => ['invalid'],
    'invalid sign type' => [['1', '1234', [1, '1'], [-1, '3']]],
    'invalid coefficient type' => [[1, 1234, [1, '1'], [-1, '3']]],
    'invalid coefficient digits' => [[1, '12x4', [1, '1'], [-1, '3']]],
    'invalid scale sign' => [[1, '1234', [1, '1'], ['-1', '3']]],
    'invalid scale type' => [[1, '1234', [1, '1'], [-1, 3]]],
    'invalid scale digits' => [[1, '1234', [1, '1'], [-1, 'x']]],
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

it('restores a legacy native threshold without a cached comparison', function (): void {
    $restored = restoreLegacyThreshold(1.25, null);
    expect($restored->getThreshold())->toBe(1.25)
        ->and($restored->accept(1.24))->toBeFalse()
        ->and($restored->accept(1.25))->toBeFalse()
        ->and($restored->accept(1.26))->toBeTrue();
});
