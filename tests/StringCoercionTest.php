<?php

declare(strict_types=1);

use Componenta\Filter\AlphaNumericFilter;
use Componenta\Filter\ContainsFilter;
use Componenta\Filter\DateRangeFilter;
use Componenta\Filter\DirectoryFilter;
use Componenta\Filter\EndsWithFilter;
use Componenta\Filter\FileExistsFilter;
use Componenta\Filter\FileExtensionFilter;
use Componenta\Filter\LengthRangeFilter;
use Componenta\Filter\MaxLengthFilter;
use Componenta\Filter\MinLengthFilter;
use Componenta\Filter\RegexFilter;
use Componenta\Filter\StartsWithFilter;
use Componenta\Filter\StringEqualsAnyFilter;
use Componenta\Filter\StringEqualsFilter;

dataset('string-value filters', [
    'alphanumeric' => [static fn() => new AlphaNumericFilter()],
    'contains' => [static fn() => new ContainsFilter('value')],
    'starts with' => [static fn() => new StartsWithFilter('value')],
    'ends with' => [static fn() => new EndsWithFilter('value')],
    'string equals' => [static fn() => new StringEqualsFilter('value')],
    'string equals any' => [static fn() => new StringEqualsAnyFilter(['value'])],
    'length range' => [static fn() => new LengthRangeFilter(1, 10)],
    'minimum length' => [static fn() => new MinLengthFilter(1)],
    'maximum length' => [static fn() => new MaxLengthFilter(10)],
    'regular expression' => [static fn() => new RegexFilter('/value/')],
    'directory' => [static fn() => new DirectoryFilter()],
    'file exists' => [static fn() => new FileExistsFilter()],
    'file extension' => [static fn() => new FileExtensionFilter(['txt'])],
    'date range' => [static fn() => new DateRangeFilter('2026-01-01', '2026-12-31')],
]);

it('rejects non-stringable objects without throwing', function (Closure $factory): void {
    expect($factory()->accept(new stdClass()))->toBeFalse();
})->with('string-value filters');

it('rejects scalar values instead of coercing them to strings', function (Closure $factory): void {
    expect($factory()->accept(123))->toBeFalse()
        ->and($factory()->accept(1.25))->toBeFalse()
        ->and($factory()->accept(true))->toBeFalse()
        ->and($factory()->accept(null))->toBeFalse();
})->with('string-value filters');

it('does not treat arrays as the literal word Array', function (): void {
    expect((new AlphaNumericFilter())->accept([]))->toBeFalse();
});

it('continues to support Stringable values where string-like values are accepted', function (): void {
    $value = new class implements Stringable {
        public function __toString(): string
        {
            return 'prefix-value-suffix';
        }
    };

    expect((new ContainsFilter('value'))->accept($value))->toBeTrue();
});

it('rejects scalars even when their string representation satisfies the configured predicate', function (mixed $value, string $text): void {
    $filters = [
        new ContainsFilter($text),
        new StartsWithFilter($text),
        new EndsWithFilter($text),
        new StringEqualsFilter($text),
        new StringEqualsAnyFilter([$text]),
        new RegexFilter('/^' . preg_quote($text, '/') . '$/D'),
        new MinLengthFilter(strlen($text)),
        new MaxLengthFilter(strlen($text)),
        new LengthRangeFilter(strlen($text), strlen($text)),
    ];

    foreach ($filters as $filter) {
        expect($filter->accept($text))->toBeTrue($filter::class)
            ->and($filter->accept($value))->toBeFalse($filter::class);
    }
})->with([
    'integer' => [123, '123'],
    'float' => [1.25, '1.25'],
    'true' => [true, '1'],
    'false' => [false, ''],
    'null' => [null, ''],
]);

it('rejects a float even when its decimal spelling has an allowed extension', function (): void {
    $filter = new FileExtensionFilter(['25']);
    expect($filter->accept('1.25'))->toBeTrue()
        ->and($filter->accept(1.25))->toBeFalse();
});

it('rejects scalar filesystem paths even when the corresponding relative string path exists', function (): void {
    $root = sys_get_temp_dir() . '/componenta-filter-' . bin2hex(random_bytes(12));
    $cwd = getcwd();
    if ($cwd === false || !mkdir($root)) {
        throw new RuntimeException('Cannot initialize filesystem fixture');
    }

    try {
        expect(mkdir($root . '/123'))->toBeTrue()
            ->and(file_put_contents($root . '/1', 'fixture'))->toBe(7)
            ->and(chdir($root))->toBeTrue();

        $directory = new DirectoryFilter();
        $file = new FileExistsFilter();
        expect($directory->accept('123'))->toBeTrue()
            ->and($directory->accept(123))->toBeFalse()
            ->and($file->accept('1'))->toBeTrue()
            ->and($file->accept(1))->toBeFalse()
            ->and($file->accept(true))->toBeFalse();
    } finally {
        chdir($cwd);
        if (is_file($root . '/1')) {
            unlink($root . '/1');
        }
        if (is_dir($root . '/123')) {
            rmdir($root . '/123');
        }
        rmdir($root);
    }
});
