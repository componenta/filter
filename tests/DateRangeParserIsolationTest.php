<?php

declare(strict_types=1);

use Componenta\Filter\DateRangeFilter;

it('does not depend on PCRE limits for absolute date parsing', function (): void {
    $timezone = new DateTimeZone('UTC');
    $range = new DateRangeFilter('2026-01-01', '2026-12-31', timezone: $timezone);
    $oldBacktrack = ini_get('pcre.backtrack_limit');
    $oldJit = ini_get('pcre.jit');

    try {
        ini_set('pcre.jit', '0');
        ini_set('pcre.backtrack_limit', '1');

        $restrictedRange = new DateRangeFilter('2026-01-01', '2026-12-31', timezone: $timezone);

        foreach ([
            ['2026-01-01', '2026-01-01T00:00:00Z', 1767225600],
            ['2026-06-01 12:00:00', '2026-06-01T12:00:00Z', 1780315200],
            ['2026-06-01T12:00:00.1', '2026-06-01T12:00:00.100000Z', 1780315200],
            ['2026-06-01T12:00:00.123456Z', '2026-06-01T12:00:00.123456Z', 1780315200],
            ['2026-06-01T12:00:00+01:30', '2026-06-01T10:30:00Z', 1780309800],
            ['2026-06-01T12:00:00-01:30', '2026-06-01T13:30:00Z', 1780320600],
        ] as [$value, $utc, $timestamp]) {
            $point = new DateRangeFilter($value, $value, timezone: $timezone);
            $instant = new DateTimeImmutable($utc);
            expect($range->accept($value))->toBeTrue()
                ->and($restrictedRange->accept($value))->toBeTrue()
                ->and($point->getMinTimestamp())->toBe($timestamp)
                ->and($point->getMaxTimestamp())->toBe($timestamp)
                ->and($point->accept($instant))->toBeTrue()
                ->and($point->accept($instant->modify('-1 microsecond')))->toBeFalse()
                ->and($point->accept($instant->modify('+1 microsecond')))->toBeFalse();
        }

        foreach ([
            '2026-02-30',
            '2026-01-01Z',
            '2026-01-01T12:00',
            '2026-01-01T12:00:00.',
            '2026-01-01T12:00:00.1234567Z',
            '2026-01-01T12:00:00+24:00',
            '2026-01-01T12:00:00+01:60',
            '2026-01-01T12:00:00+0100',
            '2026-01-01T12:00:00z',
            "2026-01-01\0",
        ] as $invalid) {
            expect($range->accept($invalid))->toBeFalse();
        }
    } finally {
        ini_set('pcre.backtrack_limit', (string) $oldBacktrack);
        ini_set('pcre.jit', (string) $oldJit);
    }
});
