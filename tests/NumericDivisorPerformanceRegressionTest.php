<?php

declare(strict_types=1);

use Componenta\Filter\MultipleOfFilter;

it('accepts equal nonzero magnitudes across exact numeric representations', function (
    int|float|string $value,
    int|float|string $divisor,
): void {
    expect((new MultipleOfFilter($divisor))->accept($value))->toBeTrue();
})->with([
    'opposite signs' => ['-12.5', '+12.5'],
    'decimal and exponent' => ['.01250e3', '-125e-1'],
    'float and decimal' => [0.125, '-0.125000'],
    'integer and decimal' => [2, '-2.0'],
    'arbitrary size exponent' => ['1.20e-100000000000000000000', '-12e-100000000000000000001'],
]);

it('distinguishes unequal magnitudes with the same decimal order', function (): void {
    $filter = new MultipleOfFilter('-12.50');

    expect($filter->accept('12.501'))->toBeFalse()
        ->and($filter->accept('125.0'))->toBeTrue();
});

it('checks huge exact divisors without pathological factorization time', function (): void {
    $base = 1_000_000_000;
    $chunks = [1];

    for ($i = 0; $i < 20_000; $i++) {
        $carry = 0;
        $count = count($chunks);

        for ($j = 0; $j < $count; $j++) {
            $value = ($chunks[$j] * 2) + $carry;

            if ($value >= $base) {
                $chunks[$j] = $value - $base;
                $carry = 1;
            } else {
                $chunks[$j] = $value;
                $carry = 0;
            }
        }

        if ($carry !== 0) {
            $chunks[] = $carry;
        }
    }

    $number = (string) array_pop($chunks);

    while ($chunks !== []) {
        $number .= str_pad((string) array_pop($chunks), 9, '0', STR_PAD_LEFT);
    }

    expect(strlen($number))->toBe(6_021);

    $previousLimit = (int) ini_get('max_execution_time');
    set_time_limit(1);

    try {
        $filter = new MultipleOfFilter($number);
        expect($filter->accept($number))->toBeTrue()
            ->and($filter->accept('-' . $number . '00e-2'))->toBeTrue();
    } finally {
        set_time_limit($previousLimit);
    }
})->group('performance');
