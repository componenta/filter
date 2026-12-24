<?php

declare(strict_types=1);

use Componenta\Filter\UniqueFilter;

it('keeps type-distinct values unique by default', function (): void {
    expect((new UniqueFilter([1, '1', 1, '1']))->toArray())->toBe([1, '1']);
});

it('keeps concurrent iterators independent', function (): void {
    $filter = new UniqueFilter([1, 1, 2, 2]);

    $first = $filter->getIterator();
    $second = $filter->getIterator();

    expect($first->current())->toBe(1)
        ->and($second->current())->toBe(1);

    $first->next();
    $second->next();

    expect($first->current())->toBe(2)
        ->and($second->current())->toBe(2);
});

it('resets uniqueness between complete iterations', function (): void {
    $filter = new UniqueFilter([1, 1, 2, 2]);

    expect($filter->toArray())->toBe([1, 2])
        ->and($filter->toArray())->toBe([1, 2]);
});


it('preserves original iterator keys even when array materialization would merge them', function (): void {
    $source = (static function (): Generator {
        yield null => 'first';
        yield '' => 'second';
        yield '1' => 'third';
        yield 1 => 'fourth';
        yield null => 'fifth';
        yield 'repeat' => 'third';
        yield '1' => 'first';
    })();

    // Record key-value pairs instead of materializing a PHP array: array
    // keys would coerce numeric strings and null, hiding incorrect yields.
    $actual = [];
    foreach ((new UniqueFilter($source))->getIterator() as $key => $value) {
        $actual[] = [$key, $value];
    }

    expect($actual)->toBe([
        [null, 'first'],
        ['', 'second'],
        ['1', 'third'],
        [1, 'fourth'],
        [null, 'fifth'],
    ]);
});


it('keeps object and array uniqueness independent across interleaved traversals', function (): void {
    $object = new stdClass();
    $other = new stdClass();
    $filter = new UniqueFilter([
        'object' => $object,
        'object-repeat' => $object,
        'array' => [1],
        'array-repeat' => [1],
        'other-object' => $other,
        'other-array' => ['1'],
        'scalar' => 1,
        'scalar-repeat' => 1,
    ]);
    $expected = [
        'object' => $object,
        'array' => [1],
        'other-object' => $other,
        'other-array' => ['1'],
        'scalar' => 1,
    ];
    $first = $filter->getIterator();
    $second = $filter->getIterator();

    foreach ($expected as $key => $value) {
        expect($first->valid())->toBeTrue()
            ->and($first->key())->toBe($key)
            ->and($first->current())->toBe($value);
        $first->next();

        expect($second->valid())->toBeTrue()
            ->and($second->key())->toBe($key)
            ->and($second->current())->toBe($value);
        $second->next();
    }

    expect($first->valid())->toBeFalse()
        ->and($second->valid())->toBeFalse()
        ->and($filter->toArray(true))->toBe($expected);
});
