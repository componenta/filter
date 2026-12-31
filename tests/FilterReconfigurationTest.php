<?php

declare(strict_types=1);

use Componenta\Filter\BetweenFilter;
use Componenta\Filter\ContainsFilter;
use Componenta\Filter\DateRangeFilter;
use Componenta\Filter\EndsWithFilter;
use Componenta\Filter\EqualsAnyFilter;
use Componenta\Filter\EqualsFilter;
use Componenta\Filter\ExcludeFilter;
use Componenta\Filter\FileExtensionFilter;
use Componenta\Filter\FilterVarFilter;
use Componenta\Filter\GreaterThanEqualsFilter;
use Componenta\Filter\InArrayFilter;
use Componenta\Filter\LengthRangeFilter;
use Componenta\Filter\LessThanEqualsFilter;
use Componenta\Filter\LessThanFilter;
use Componenta\Filter\MaxLengthFilter;
use Componenta\Filter\MinLengthFilter;
use Componenta\Filter\NotEqualsAnyFilter;
use Componenta\Filter\NotEqualsFilter;
use Componenta\Filter\PercentageFilter;
use Componenta\Filter\PropertyEqualsFilter;
use Componenta\Filter\PropertyExistsFilter;
use Componenta\Filter\RandomFilter;
use Componenta\Filter\RangeFilter;
use Componenta\Filter\RegexFilter;
use Componenta\Filter\StartsWithFilter;
use Componenta\Filter\StringEqualsAnyFilter;
use Componenta\Filter\StringEqualsFilter;

it('changes the substring and ASCII case mode independently while keeping the bound source', function (): void {
    $items = ['first' => 'desk', 'second' => 'red pen', 'third' => 'PENCIL', 'fourth' => 'Desk'];
    $original = new ContainsFilter('desk', true, $items);
    $pens = $original->withSubstring('pen');
    $both = $pens->withCaseSensitive(false);

    expect($both->getSubstring())->toBe('pen')
        ->and($both->isCaseSensitive())->toBeFalse()
        ->and(iterator_to_array($both))->toBe(['second' => 'red pen', 'third' => 'PENCIL'])
        ->and(iterator_to_array($pens))->toBe(['second' => 'red pen'])
        ->and(iterator_to_array($original))->toBe(['first' => 'desk']);
});

it('preserves the other endpoint and the exclusive comparison when replacing numeric bounds', function (): void {
    $base = new BetweenFilter('1.5', 5, false, [1, 2, 3, 4, 5]);
    $raised = $base->withMin('2.0');
    $narrowed = $raised->withMax(4);

    expect($narrowed->getMin())->toBe('2.0')
        ->and($narrowed->getMax())->toBe(4)
        ->and($narrowed->isInclusive())->toBeFalse()
        ->and(iterator_to_array($narrowed))->toBe([2 => 3])
        ->and(iterator_to_array($raised))->toBe([2 => 3, 3 => 4])
        ->and(iterator_to_array($base))->toBe([1 => 2, 2 => 3, 3 => 4]);
});

it('preserves endpoint inclusion when moving a comparison threshold', function (
    string $class, array $original, array $changed,
): void {
    $source = new $class(2, ['low' => 1, 'mid' => '2', 'high' => 3]);
    $copy = $source->withThreshold('3');

    expect($copy->getThreshold())->toBe('3')
        ->and(iterator_to_array($copy))->toBe($changed)
        ->and(iterator_to_array($source))->toBe($original);
})->with([
    'less' => [LessThanFilter::class, ['low' => 1], ['low' => 1, 'mid' => '2']],
    'at most' => [LessThanEqualsFilter::class, ['low' => 1, 'mid' => '2'], ['low' => 1, 'mid' => '2', 'high' => 3]],
    'at least' => [GreaterThanEqualsFilter::class, ['mid' => '2', 'high' => 3], ['high' => 3]],
]);

it('preserves byte length bounds and source keys after narrowing the interval', function (): void {
    $items = ['x', 'é', 'abc', 'abcd'];
    $base = new LengthRangeFilter(1, 4, $items);
    $lower = $base->withMinLength(2);
    $both = $lower->withMaxLength(3);

    expect($both->getMinLength())->toBe(2)
        ->and($both->getMaxLength())->toBe(3)
        ->and(iterator_to_array($both))->toBe([1 => 'é', 2 => 'abc'])
        ->and(iterator_to_array($lower))->toBe([1 => 'é', 2 => 'abc', 3 => 'abcd'])
        ->and(iterator_to_array($base))->toBe($items);
});

it('keeps the byte on the new inclusive boundary for single-sided length filters', function (): void {
    $items = ['A', 'é', 'abc'];
    $min = new MinLengthFilter(3, $items);
    $max = new MaxLengthFilter(1, $items);
    $atLeast = $min->withMinLength(2);
    $atMost = $max->withMaxLength(2);

    expect($atLeast->getMinLength())->toBe(2)
        ->and($atMost->getMaxLength())->toBe(2)
        ->and(iterator_to_array($atLeast))->toBe([1 => 'é', 2 => 'abc'])
        ->and(iterator_to_array($atMost))->toBe(['A', 'é'])
        ->and(iterator_to_array($min))->toBe([2 => 'abc'])
        ->and(iterator_to_array($max))->toBe(['A']);
});

it('retains the keyed source when changing the size of the selected prefix', function (): void {
    $base = new PercentageFilter(100, ['one' => 1, 'two' => 2, 'three' => 3]);
    $half = $base->withPercentage(50);

    expect($half->getPercentage())->toBe(50.0)
        ->and(iterator_to_array($half))->toBe(['one' => 1])
        ->and(iterator_to_array($base))->toBe(['one' => 1, 'two' => 2, 'three' => 3]);
});

it('retains the comparison target when switching equality to loose mode', function (
    string $class, array $original, array $strict, array $loose,
): void {
    $base = new $class(2, true, [1, '1', 2]);
    $ones = $base->withExpected(1);
    $coerced = $ones->withStrict(false);

    expect($coerced->getExpected())->toBe(1)
        ->and($coerced->isStrict())->toBeFalse()
        ->and(iterator_to_array($coerced))->toBe($loose)
        ->and(iterator_to_array($ones))->toBe($strict)
        ->and(iterator_to_array($base))->toBe($original);
})->with([
    'equal' => [EqualsFilter::class, [2 => 2], [1], [1, '1']],
    'not equal' => [NotEqualsFilter::class, [1, '1'], [1 => '1', 2 => 2], [2 => 2]],
]);

it('switches list membership to loose comparison without changing the original selection', function (
    string $class, array $strict, array $loose,
): void {
    $base = new $class([1, 3], true, [1, '1', 2, '3']);
    $copy = $base->withStrict(false);

    expect($copy->isStrict())->toBeFalse()
        ->and(iterator_to_array($copy))->toBe($loose)
        ->and(iterator_to_array($base))->toBe($strict);
})->with([
    'included' => [InArrayFilter::class, [1], [1, '1', 3 => '3']],
    'matches any' => [EqualsAnyFilter::class, [1], [1, '1', 3 => '3']],
    'excluded' => [ExcludeFilter::class, [1 => '1', 2 => 2, 3 => '3'], [2 => 2]],
    'matches none' => [NotEqualsAnyFilter::class, [1 => '1', 2 => 2, 3 => '3'], [2 => 2]],
]);

it('changes the selected property separately from the expected value and comparison mode', function (): void {
    $a = (object) ['id' => 7, 'code' => 0];
    $b = (object) ['code' => 7];
    $c = (object) ['code' => '8'];
    $d = (object) ['code' => 8];
    $rows = [$a, $b, $c, $d];
    $byId = new PropertyEqualsFilter('id', 7, true, $rows);
    $byCode = $byId->withProperty('code');
    $eight = $byCode->withExpected(8);
    $either = $eight->withStrict(false);

    expect($either->getProperty())->toBe('code')
        ->and($either->getExpected())->toBe(8)
        ->and($either->isStrict())->toBeFalse()
        ->and(iterator_to_array($either))->toBe([2 => $c, 3 => $d])
        ->and(iterator_to_array($eight))->toBe([3 => $d])
        ->and(iterator_to_array($byCode))->toBe([1 => $b])
        ->and(iterator_to_array($byId))->toBe([$a]);
});

it('can switch from an absent property to a present null property', function (): void {
    $row = (object) ['code' => null];
    $base = new PropertyExistsFilter('id', [$row, new stdClass()]);
    $copy = $base->withProperty('code');

    expect($copy->getProperty())->toBe('code')
        ->and(iterator_to_array($copy))->toBe([$row])
        ->and(iterator_to_array($base))->toBe([]);
});

it('matches only the configured end of a string after changing the affix and case mode', function (): void {
    $items = ['cap', 'app', 'APPLE', 'pineAPP', 'capable'];
    $prefix = new StartsWithFilter('cap', true, $items);
    $suffix = new EndsWithFilter('cap', true, $items);
    $start = $prefix->withPrefix('app')->withCaseSensitive(false);
    $end = $suffix->withSuffix('app')->withCaseSensitive(false);

    expect($start->getPrefix())->toBe('app')
        ->and($start->isCaseSensitive())->toBeFalse()
        ->and(iterator_to_array($start))->toBe([1 => 'app', 2 => 'APPLE'])
        ->and($end->getSuffix())->toBe('app')
        ->and($end->isCaseSensitive())->toBeFalse()
        ->and(iterator_to_array($end))->toBe([1 => 'app', 3 => 'pineAPP'])
        ->and(iterator_to_array($prefix))->toBe([0 => 'cap', 4 => 'capable'])
        ->and(iterator_to_array($suffix))->toBe(['cap']);
});

it('keeps whole-string equality distinct from substring matching after reconfiguration', function (): void {
    $base = new StringEqualsFilter('no', true, ['no', 'yes', 'YES', 'yesterday']);
    $yes = $base->withExpected('yes');
    $either = $yes->withCaseSensitive(false);

    expect($either->getExpected())->toBe('yes')
        ->and($either->isCaseSensitive())->toBeFalse()
        ->and(iterator_to_array($either))->toBe([1 => 'yes', 2 => 'YES'])
        ->and(iterator_to_array($yes))->toBe([1 => 'yes'])
        ->and(iterator_to_array($base))->toBe(['no']);
});

it('evaluates a new expression on the same strings and rejects malformed replacements', function (): void {
    $base = new RegexFilter('/^a/', ['ab', 'bc', 'ac', 1]);
    $copy = $base->withPattern('/c$/');

    expect($copy->getPattern())->toBe('/c$/')
        ->and(iterator_to_array($copy))->toBe([1 => 'bc', 2 => 'ac'])
        ->and(fn () => $copy->withPattern('/[/'))->toThrow(InvalidArgumentException::class)
        ->and(iterator_to_array($base))->toBe([0 => 'ab', 2 => 'ac']);
});

it('retains the input validation options when switching the native filter', function (): void {
    $base = new FilterVarFilter(FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE, ['12', 'off', 'invalid', '0']);
    $copy = $base->withFilter(FILTER_VALIDATE_BOOLEAN);

    expect($copy->getFilter())->toBe(FILTER_VALIDATE_BOOLEAN)
        ->and($copy->getOptions())->toBe(FILTER_NULL_ON_FAILURE)
        ->and(iterator_to_array($copy))->toBe([1 => 'off', 3 => '0'])
        ->and(iterator_to_array($base))->toBe([0 => '12', 3 => '0']);
});

it('applies the new case mode to each lookup even after the original list has been read', function (): void {
    $names = new StringEqualsAnyFilter(['kt', 'ts'], true, ['KT', 'ts', 'TS']);
    $files = new FileExtensionFilter(['kt', 'ts'], true, ['a.KT', 'b.ts', 'c.TS']);
    expect(iterator_to_array($names))->toBe([1 => 'ts'])
        ->and(iterator_to_array($files))->toBe([1 => 'b.ts']);

    $foldedNames = $names->withCaseSensitive(false);
    $foldedFiles = $files->withCaseSensitive(false);
    expect($foldedNames->isCaseSensitive())->toBeFalse()
        ->and($foldedFiles->isCaseSensitive())->toBeFalse()
        ->and(iterator_to_array($foldedNames))->toBe(['KT', 'ts', 'TS'])
        ->and(iterator_to_array($foldedFiles))->toBe(['a.KT', 'b.ts', 'c.TS'])
        ->and($names->accept('KT'))->toBeFalse()
        ->and($files->accept('a.KT'))->toBeFalse();
});

it('preserves the lower bound and timezone when moving a date deadline by one microsecond', function (): void {
    $times = ['2024-01-01 09:59:59', '2024-01-01 10:00:00', '2024-01-01 10:00:00.000001'];
    $base = new DateRangeFilter('2024-01-01T08:00:00Z', '2024-01-01T08:00:00Z', $times, new DateTimeZone('+02:00'));
    $copy = $base->withMaxDate('2024-01-01 10:00:00.000001');

    expect(iterator_to_array($copy))->toBe([1 => $times[1], 2 => $times[2]])
        ->and(iterator_to_array($base))->toBe([1 => $times[1]]);
});

it('moves the lower endpoint without dropping an inclusive upper endpoint', function (): void {
    $base = new RangeFilter(0, 3, ['0', '1.50', '3', '3.01']);
    $copy = $base->withMin('1.5');

    expect(iterator_to_array($copy))->toBe([1 => '1.50', 2 => '3'])
        ->and(iterator_to_array($base))->toBe(['0', '1.50', '3']);
});

it('draws from the replacement randomizer without advancing the original engine', function (): void {
    $original = new Random\Randomizer(new Random\Engine\Mt19937(1));
    $control = new Random\Randomizer(new Random\Engine\Mt19937(1));
    $replacement = new Random\Randomizer(new Random\Engine\Mt19937(42));
    $base = new RandomFilter(0.5, ['a', 'b', 'c'], $original);
    $copy = $base->withRandomizer($replacement);

    // Native nextFloat() with seed 42 starts with 0.79654, 0.18343, 0.77969.
    expect(iterator_to_array($copy))->toBe([1 => 'b'])
        ->and($original->nextFloat())->toBe($control->nextFloat());
});
