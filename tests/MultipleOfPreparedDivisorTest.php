<?php

declare(strict_types=1);

use Componenta\Filter\MultipleOfFilter;

it('uses exact integer remainder semantics even at integer boundaries', function (): void {
    // Expected results are exact rational divisibility, independently
    // checked for both 32-bit and 64-bit native integer limits. Do not use
    // the same remainder expression as MultipleOfFilter's integer path.
    $divisors = [PHP_INT_MIN, PHP_INT_MAX, -3, -1, 1, 3];
    foreach ([
        [PHP_INT_MIN, [true, false, false, true, true, false]],
        [PHP_INT_MAX, [false, true, false, true, true, false]],
        [-3, [false, false, true, true, true, true]],
        [-1, [false, false, false, true, true, false]],
        [0, [true, true, true, true, true, true]],
        [1, [false, false, false, true, true, false]],
        [3, [false, false, true, true, true, true]],
    ] as [$value, $expected]) {
        foreach ($divisors as $index => $divisor) {
            expect((new MultipleOfFilter($divisor))->accept($value))->toBe(
                $expected[$index],
                "integer divisibility: $value / $divisor",
            );
        }
    }
});

it('preserves exact results before and after preparation and across immutable copies', function (): void {
    $filter = new MultipleOfFilter('0.000125');
    $values = ['0.000375', '0.000376', '0', '0.00125', '-0.00125', '0.000124', NAN, 'bad'];
    $expected = [true, false, true, true, true, false, false, false];

    for ($pass = 0; $pass < 3; $pass++) {
        expect(array_map($filter->accept(...), $values))->toBe($expected);
    }

    expect($filter->withIterable($values)->toArray())->toBe(['0.000375', '0', '0.00125', '-0.00125'])
        ->and($filter->withDivisor('0.000376')->accept('0.000376'))->toBeTrue()
        ->and($filter->accept('0.000376'))->toBeFalse();
});
