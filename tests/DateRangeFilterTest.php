<?php

declare(strict_types=1);

use Componenta\Filter\DateRangeFilter;

it('compares instants outside the signed 32-bit timestamp range without narrowing', function (): void {
    $range = new DateRangeFilter(
        '1900-01-01T00:00:00.000001Z',
        '2050-01-01T00:00:00.000001Z',
        timezone: new DateTimeZone('UTC'),
    );

    expect($range->accept('1900-01-01'))->toBeFalse()
        ->and($range->accept(new DateTimeImmutable('1900-01-01T00:00:00.000001Z')))->toBeTrue()
        ->and($range->accept('2038-01-19 03:14:07'))->toBeTrue()
        ->and($range->accept('2050-01-01 00:00:00.000001'))->toBeTrue()
        ->and($range->accept('2050-01-01T00:00:00.000002Z'))->toBeFalse()
        ->and($range->withTimezone(new DateTimeZone('+02:00'))->accept('2050-01-01 02:00:00.000001'))->toBeTrue();
});

it('preserves exact timestamps across an ambiguous DST hour', function (): void {
    $previousTimezone = date_default_timezone_get();
    date_default_timezone_set('Europe/Copenhagen');

    try {
        $firstOccurrence = 1792888200;  // 2026-10-25 02:30:00 +02:00
        $secondOccurrence = 1792891800; // 2026-10-25 02:30:00 +01:00

        $filter = DateRangeFilter::fromTimestamps($firstOccurrence, $secondOccurrence);

        expect($filter->accept(new DateTimeImmutable('@' . ($firstOccurrence - 1))))->toBeFalse()
            ->and($filter->accept(new DateTimeImmutable('@' . $firstOccurrence)))->toBeTrue()
            ->and($filter->accept(new DateTimeImmutable('@' . $secondOccurrence)))->toBeTrue()
            ->and($filter->accept(new DateTimeImmutable('@' . ($secondOccurrence + 1))))->toBeFalse();
    } finally {
        date_default_timezone_set($previousTimezone);
    }
});

it('includes a date when both range endpoints are equal', function (): void {
    $filter = new DateRangeFilter('2026-01-01', '2026-01-01');

    expect($filter->accept('2026-01-01'))->toBeTrue()
        ->and($filter->accept('2025-12-31'))->toBeFalse()
        ->and($filter->accept('2026-01-02'))->toBeFalse();
});

it('compares fractional seconds exactly', function (): void {
    $filter = new DateRangeFilter(
        '2026-06-01T12:00:00.200000+00:00',
        '2026-06-01T12:00:00.300000+00:00',
    );

    expect($filter->accept('2026-06-01T12:00:00.100000+00:00'))->toBeFalse()
        ->and($filter->accept('2026-06-01T12:00:00.250000+00:00'))->toBeTrue()
        ->and($filter->accept('2026-06-01T12:00:00.400000+00:00'))->toBeFalse();
});

it('orders fractional seconds correctly before the Unix epoch', function (): void {
    $filter = new DateRangeFilter(
        '1969-12-31T23:59:59.200000+00:00',
        '1969-12-31T23:59:59.800000+00:00',
    );

    expect($filter->accept('1969-12-31T23:59:59.100000+00:00'))->toBeFalse()
        ->and($filter->accept('1969-12-31T23:59:59.200000+00:00'))->toBeTrue()
        ->and($filter->accept('1969-12-31T23:59:59.500000+00:00'))->toBeTrue()
        ->and($filter->accept('1969-12-31T23:59:59.800000+00:00'))->toBeTrue()
        ->and($filter->accept('1969-12-31T23:59:59.900000+00:00'))->toBeFalse();
});

it('binds and filters an iterable through the date predicate', function (): void {
    $filter = new DateRangeFilter(
        '2026-06-01T12:00:00+00:00',
        '2026-06-01T13:00:00+00:00',
        [
            'before' => '2026-06-01T11:59:59+00:00',
            'inside' => '2026-06-01T12:30:00+00:00',
            'after' => '2026-06-01T13:00:01+00:00',
        ],
    );

    expect($filter->toArray(preserveKeys: true))->toBe([
        'inside' => '2026-06-01T12:30:00+00:00',
    ]);
});

it('trims surrounding whitespace from absolute date strings', function (): void {
    $filter = new DateRangeFilter(
        ' 2026-06-01T12:00:00+00:00 ',
        "\t2026-06-01T13:00:00+00:00\n",
    );

    expect($filter->accept(' 2026-06-01T12:30:00+00:00 '))->toBeTrue();
});

it('captures its timezone instead of depending on later global timezone changes', function (): void {
    $previousTimezone = date_default_timezone_get();
    date_default_timezone_set('Europe/Copenhagen');

    try {
        $filter = new DateRangeFilter(
            '2026-06-01 12:00:00',
            '2026-06-01 12:00:00',
        );

        date_default_timezone_set('UTC');

        expect($filter->accept('2026-06-01 12:00:00'))->toBeTrue();
    } finally {
        date_default_timezone_set($previousTimezone);
    }
});

it('interprets local bounds in an explicit timezone', function (): void {
    $previousTimezone = date_default_timezone_get();
    date_default_timezone_set('UTC');

    try {
        $filter = new DateRangeFilter(
            '2026-06-01 12:00:00',
            '2026-06-01 12:00:00',
            timezone: new DateTimeZone('Asia/Tokyo'),
        );

        expect($filter->accept('2026-06-01T03:00:00+00:00'))->toBeTrue()
            ->and($filter->accept('2026-06-01T12:00:00+00:00'))->toBeFalse();
    } finally {
        date_default_timezone_set($previousTimezone);
    }
});

it('interprets local bounds in fixed-offset timezones without transition tables', function (): void {
    $filter = new DateRangeFilter(
        '2026-06-01 12:00:00',
        '2026-06-01 13:00:00',
        timezone: new DateTimeZone('+02:00'),
    );

    expect($filter->accept('2026-06-01T10:30:00+00:00'))->toBeTrue()
        ->and($filter->accept('2026-06-01T12:30:00+00:00'))->toBeFalse();
});

it('rejects local times normalized through a DST gap', function (): void {
    $timezone = new DateTimeZone('Europe/Copenhagen');

    expect(fn() => new DateRangeFilter(
        '2026-03-29 02:30:00',
        '2026-03-29 04:00:00',
        timezone: $timezone,
    ))->toThrow(InvalidArgumentException::class);

    $filter = new DateRangeFilter(
        '2026-03-29 01:00:00',
        '2026-03-29 04:00:00',
        timezone: $timezone,
    );

    expect($filter->accept('2026-03-29 02:30:00'))->toBeFalse();
});

it('rejects ambiguous local times in a DST overlap unless an offset is explicit', function (): void {
    $timezone = new DateTimeZone('Europe/Copenhagen');

    expect(fn() => new DateRangeFilter(
        '2026-10-25 02:30:00',
        '2026-10-25 04:00:00',
        timezone: $timezone,
    ))->toThrow(InvalidArgumentException::class);

    $filter = new DateRangeFilter(
        '2026-10-25T02:30:00+02:00',
        '2026-10-25T02:30:00+01:00',
        timezone: $timezone,
    );

    expect($filter->accept('2026-10-25 02:30:00'))->toBeFalse()
        ->and($filter->accept('2026-10-25T02:30:00+02:00'))->toBeTrue()
        ->and($filter->accept('2026-10-25T02:30:00+01:00'))->toBeTrue();
});

it('keeps the boundaries around a DST overlap unambiguous', function (): void {
    $timezone = new DateTimeZone('Europe/Copenhagen');
    $filter = new DateRangeFilter(
        '2026-10-25T00:00:00+02:00',
        '2026-10-25T04:00:00+01:00',
        timezone: $timezone,
    );

    expect($filter->accept('2026-10-25 01:30:00'))->toBeTrue()
        ->and($filter->accept('2026-10-25 02:30:00'))->toBeFalse()
        ->and($filter->accept('2026-10-25 03:00:00'))->toBeTrue()
        ->and($filter->accept('2026-10-25 03:30:00'))->toBeTrue();
});

it('treats date-only input as strict local midnight across timezone transitions', function (): void {
    expect(fn() => new DateRangeFilter(
        '2023-04-28',
        '2023-04-29',
        timezone: new DateTimeZone('Africa/Cairo'),
    ))->toThrow(InvalidArgumentException::class);

    expect(fn() => new DateRangeFilter(
        '2020-11-01',
        '2020-11-02',
        timezone: new DateTimeZone('America/Havana'),
    ))->toThrow(InvalidArgumentException::class);
});

it('accepts absolute DateTimeInterface instants', function (): void {
    $filter = new DateRangeFilter(
        new DateTimeImmutable('2026-06-01T10:00:00+00:00'),
        new DateTimeImmutable('2026-06-01T12:00:00+00:00'),
    );

    expect($filter->accept(new DateTimeImmutable('2026-06-01T11:00:00+00:00')))->toBeTrue()
        ->and($filter->accept(new DateTimeImmutable('2026-06-01T13:00:00+00:00')))->toBeFalse();
});

it('rejects numeric UTC offsets outside RFC 3339 bounds', function (): void {
    $valid = new DateRangeFilter(
        '2026-01-01T00:00:00+23:59',
        '2026-01-01T01:00:00+23:59',
    );

    expect($valid->accept('2026-01-01T00:30:00+23:59'))->toBeTrue()
        ->and($valid->accept('2026-01-01T00:30:00+24:00'))->toBeFalse()
        ->and($valid->accept('2026-01-01T00:30:00-24:00'))->toBeFalse();

    expect(fn() => new DateRangeFilter(
        '2026-01-01T00:00:00+24:00',
        '2026-01-01T01:00:00+24:00',
    ))->toThrow(InvalidArgumentException::class);
});

it('rejects malformed date bounds', function (string $min, string $max): void {
    new DateRangeFilter($min, $max);
})->with([
    'malformed minimum' => ['not-a-date', '2026-12-31'],
    'malformed maximum' => ['2026-01-01', 'not-a-date'],
])->throws(InvalidArgumentException::class);

it('rejects relative and impossible date strings', function (string $date): void {
    new DateRangeFilter($date, '2026-12-31');
})->with([
    'relative' => 'tomorrow',
    'impossible calendar date' => '2026-02-30',
    'impossible calendar date with explicit offset' => '2026-02-30T12:00:00+00:00',
    'normalized clock time with explicit offset' => '2026-01-01T25:00:00+00:00',
])->throws(InvalidArgumentException::class);

it('rejects relative and impossible date values during filtering', function (string $date): void {
    $filter = new DateRangeFilter('2026-01-01', '2026-12-31');

    expect($filter->accept($date))->toBeFalse();
})->with([
    'relative' => 'tomorrow',
    'impossible calendar date' => '2026-02-30',
    'impossible calendar date with explicit offset' => '2026-02-30T12:00:00+00:00',
    'normalized clock time with explicit offset' => '2026-01-01T25:00:00+00:00',
]);

it('rejects a date range whose minimum is after its maximum', function (): void {
    new DateRangeFilter('2026-12-31', '2026-01-01');
})->throws(InvalidArgumentException::class);

it('rejects reversed timestamp bounds', function (): void {
    DateRangeFilter::fromTimestamps(2, 1);
})->throws(InvalidArgumentException::class);


it('rejects malformed or normalized absolute date spellings in both configuration and candidates', function (string $invalid): void {
    $timezone = new DateTimeZone('UTC');
    $filter = new DateRangeFilter('2026-01-01', '2026-12-31', timezone: $timezone);
    expect($filter->accept('2026-06-01T12:34:56Z'))->toBeTrue()
        ->and($filter->accept($invalid))->toBeFalse()
        ->and(fn() => new DateRangeFilter($invalid, '2026-12-31', timezone: $timezone))->toThrow(InvalidArgumentException::class)
        ->and(fn() => new DateRangeFilter('2026-01-01', $invalid, timezone: $timezone))->toThrow(InvalidArgumentException::class);
})->with([
    'unpadded month' => ['2026-6-01'],
    'unpadded day' => ['2026-06-1'],
    'slash separator' => ['2026/06/01'],
    'non-ASCII year' => ['２０２６-06-01'],
    'unpadded hour' => ['2026-06-01T2:34:56'],
    'unpadded minute' => ['2026-06-01T12:4:56'],
    'unpadded second' => ['2026-06-01T12:34:6'],
    'missing seconds' => ['2026-06-01T12:34'],
    'leap second' => ['2026-06-01T12:34:60Z'],
    'normalized hour' => ['2026-06-01T24:00:00Z'],
    'unpadded offset hour' => ['2026-06-01T12:34:56+1:30'],
    'unpadded offset minute' => ['2026-06-01T12:34:56+01:3'],
    'compact offset' => ['2026-06-01T12:34:56+0130'],
    'invalid offset minute' => ['2026-06-01T12:34:56+01:60'],
    'offset seconds' => ['2026-06-01T12:34:56+01:30:01'],
    'lowercase UTC suffix' => ['2026-06-01T12:34:56z'],
    'too many fractional digits' => ['2026-06-01T12:34:56.1234567Z'],
]);

it('compares the complete microsecond instant across valid positive and negative offset limits', function (): void {
    $filter = new DateRangeFilter('2026-06-01T12:00:00.123456Z', '2026-06-01T12:00:00.123456Z');
    expect($filter->accept('2026-06-02T11:59:00.123456+23:59'))->toBeTrue()
        ->and($filter->accept('2026-05-31T12:01:00.123456-23:59'))->toBeTrue()
        ->and($filter->accept('2026-06-02T11:59:00.123455+23:59'))->toBeFalse()
        ->and($filter->accept('2026-05-31T12:01:00.123457-23:59'))->toBeFalse();
});

it('rejects exactly the repeated local wall-time interval during the autumn transition', function (): void {
    $filter = new DateRangeFilter(
        '2026-10-25T00:00:00Z',
        '2026-10-25T04:00:00Z',
        timezone: new DateTimeZone('Europe/Copenhagen'),
    );

    expect($filter->accept('2026-10-25T02:00:00.000000'))->toBeFalse()
        ->and($filter->accept('2026-10-25T02:59:59.999999'))->toBeFalse()
        ->and($filter->accept('2026-10-25T03:00:00.000000'))->toBeTrue()
        ->and($filter->accept('2026-10-25T02:00:00.000000+02:00'))->toBeTrue()
        ->and($filter->accept('2026-10-25T02:59:59.999999+01:00'))->toBeTrue();
});


it('rejects invalid absolute spellings even when their interpreted instants lie inside the range', function (string $invalid, string $valid): void {
    $timezone = new DateTimeZone('UTC');
    $minimum = '2026-06-01T00:00:00Z';
    $maximum = '2026-06-04T00:00:00Z';
    $filter = new DateRangeFilter($minimum, $maximum, timezone: $timezone);

    // Check an independently specified, in-range UTC instant first.
    // Rejection must be caused by the spelling, not interval membership.
    expect($filter->accept($valid))->toBeTrue()
        ->and($filter->accept($invalid))->toBeFalse()
        ->and(fn () => new DateRangeFilter($invalid, $maximum, timezone: $timezone))->toThrow(InvalidArgumentException::class)
        ->and(fn () => new DateRangeFilter($minimum, $invalid, timezone: $timezone))->toThrow(InvalidArgumentException::class);
})->with([
    'negative offset exceeds 23 hours' => ['2026-06-02T12:34:56-24:00', '2026-06-03T12:34:56Z'],
    'non-digit year with explicit offset' => ['.026-06-02T12:34:56Z', '2026-06-02T12:34:56Z'],
    'lowercase time separator' => ['2026-06-02t12:34:56Z', '2026-06-02T12:34:56Z'],
    'tab time separator' => ["2026-06-02\t12:34:56Z", '2026-06-02T12:34:56Z'],
    'dot before minute' => ['2026-06-02T12.34:56Z', '2026-06-02T12:34:56Z'],
    'dot before second' => ['2026-06-02T12:34.56Z', '2026-06-02T12:34:56Z'],
]);

it('rejects truncated absolute dates without PHP diagnostics', function (): void {
    $filter = new DateRangeFilter('2026-06-01T00:00:00Z', '2026-06-04T00:00:00Z', timezone: new DateTimeZone('UTC'));
    $diagnostics = [];
    set_error_handler(static function (int $severity, string $message) use (&$diagnostics): bool {
        $diagnostics[] = [$severity, $message];

        return true;
    }, E_WARNING | E_NOTICE);

    try {
        foreach (['', '1', '2026', '2026-', '2026-0', '2026-06', '2026-06-', '2026-06-0'] as $invalid) {
            expect($filter->accept($invalid))->toBeFalse();
        }

        expect($diagnostics)->toBe([]);
    } finally {
        restore_error_handler();
    }
});
