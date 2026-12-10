<?php

declare(strict_types=1);

use Componenta\Filter\UniqueFilter;

it('preserves strict scalar equality including binary strings, infinities and signed zero', function (): void {
    $source = [1, '1', 1.0, true, null, false, 0, '', '0', -0.0, 0.0, "\0", "\0", INF, INF, -INF, -INF, 1];
    $result = (new UniqueFilter($source))->toArray();

    expect($result)->toBe([1, '1', 1.0, true, null, false, 0, '', '0', -0.0, "\0", INF, -INF])
        ->and(fdiv(1.0, $result[9]))->toBe(-INF);
});

it('never deduplicates NaN or replaces its original value and key', function (): void {
    // Quiet NaNs with different payloads and signs, including a repeated
    // bit pattern. Strict inequality does not authorize rewriting values.
    $bits = [
        'first' => '7ff8000000000001',
        7 => 'fff8000000000042',
        'repeat' => '7ff8000000000001',
    ];
    $source = array_map(static fn (string $encoded): float => unpack('Evalue', hex2bin($encoded))['value'], $bits);
    $result = (new UniqueFilter($source))->toArray(true);

    expect(array_keys($result))->toBe(['first', 7, 'repeat']);
    foreach ($result as $value) {
        expect(is_float($value) && is_nan($value))->toBeTrue();
    }

    expect(array_map(static fn (float $value): string => bin2hex(pack('E', $value)), $result))->toBe($bits);
});

it('preserves strict identity of objects and resources and strict array comparison', function (): void {
    $first = new stdClass();
    $second = new stdClass();
    $resource = fopen('php://memory', 'r+');
    $otherResource = fopen('php://memory', 'r+');

    try {
        $source = [$first, $second, $first, [1], ['1'], [1], $resource, $otherResource, $resource];
        expect((new UniqueFilter($source))->toArray())->toBe([$first, $second, [1], ['1'], $resource, $otherResource]);
    } finally {
        fclose($resource);
        fclose($otherResource);
    }
});

it('preserves the first occurrence and its key over a large scalar iterable', function (): void {
    $source = (static function (): Generator {
        for ($i = 0; $i < 20000; $i++) {
            yield 'first-' . $i => $i;
            yield 'duplicate-' . $i => $i;
        }
    })();
    $result = (new UniqueFilter($source))->toArray(true);
    expect($result)->toHaveCount(20000)
        ->and(array_keys($result))->toBe(array_map(static fn(int $i): string => 'first-' . $i, range(0, 19999)))
        ->and(array_values($result))->toBe(range(0, 19999));
});


it('keeps negative unit distinct from either signed zero, while preserving the first zero representation', function (): void {
    foreach ([-0.0, 0.0] as $zero) {
        $filter = new UniqueFilter(['unit' => -1.0, 'zero' => $zero, 'repeat' => -$zero, 'unit-again' => -1.0]);
        $actual = $filter->toArray(true);
        expect($actual)->toBe(['unit' => -1.0, 'zero' => $zero])
            ->and(bin2hex(pack('E', $actual['zero'])))->toBe(bin2hex(pack('E', $zero)));
    }
});


it('preserves strict float and binary string identity even with overlapping byte spellings', function (): void {
    // All eight-byte words below encode finite, nonzero binary64 values
    // on either byte order. Binary strings are still distinct from floats,
    // including the strings obtained by removing, adding or moving bytes.
    $values = [];
    foreach (['s:ABCDEF', 'ABCDEFs:', 'f:UVWXYZ', 'UVWXYZf:'] as $bytes) {
        $number = unpack('d', $bytes)[1];
        $values[] = $number;
        $values[] = $bytes;
        $values[] = substr($bytes, 2);
        $values[] = substr($bytes, 2) . 'f:';
        $values[] = 'f:' . substr($bytes, 0, -2);
    }

    // Independent strict identity oracle. No string conversion or use of
    // the filter's scalar key implementation to determine expected values.
    // Reverse the first occurrences, not the entire palindromic source.
    // Reversing the latter would repeat exactly the same observation.
    foreach ([$values, array_reverse($values)] as $order) {
        $expected = [];
        $source = [...$order, ...array_reverse($order)];
        foreach ($source as $value) {
            if (!in_array($value, $expected, true)) {
                $expected[] = $value;
            }
        }

        expect((new UniqueFilter($source))->toArray())->toBe($expected);
    }
});
