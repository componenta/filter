<?php

declare(strict_types=1);

use Componenta\Filter\FilterVarFilter;

it('does not let sanitizer defaults mask native failures', function (int $id): void {
    $options = ['options' => ['default' => 'fallback']];

    foreach ([0, FILTER_NULL_ON_FAILURE] as $failureFlag) {
        $scalar = new FilterVarFilter($id, ['flags' => $failureFlag] + $options);
        $required = new FilterVarFilter($id, ['flags' => FILTER_REQUIRE_ARRAY | $failureFlag] + $options);
        $forced = new FilterVarFilter($id, ['flags' => FILTER_FORCE_ARRAY | $failureFlag] + $options);

        expect($scalar->accept(new stdClass()))->toBeFalse()
            ->and($scalar->accept('fallback'))->toBeTrue()
            ->and($required->accept(['value', [new stdClass()]]))->toBeFalse()
            ->and($required->accept(['fallback', ['value']]))->toBeTrue()
            ->and($forced->accept(new stdClass()))->toBeFalse()
            ->and($forced->accept('fallback'))->toBeTrue();
    }
})->with([FILTER_DEFAULT, FILTER_SANITIZE_EMAIL, FILTER_SANITIZE_NUMBER_INT, FILTER_SANITIZE_SPECIAL_CHARS]);

it('treats callback results as atomic values in all native array modes', function (): void {
    $seen = [];
    $callback = static function (mixed $value) use (&$seen): mixed {
        $seen[] = $value;

        return match ($value) {
            'reject' => false,
            'null' => null,
            'zero' => 0,
            'empty' => [],
            default => ['data' => [false, null]],
        };
    };
    $scalar = new FilterVarFilter(FILTER_CALLBACK, ['options' => $callback]);
    expect($scalar->accept('array'))->toBeTrue();

    foreach ([0, FILTER_NULL_ON_FAILURE] as $failureFlag) {
        $required = $scalar->withOptions(['flags' => FILTER_REQUIRE_ARRAY | $failureFlag, 'options' => $callback]);
        $forced = $scalar->withOptions(['flags' => FILTER_FORCE_ARRAY | $failureFlag, 'options' => $callback]);

        $seen = [];
        expect($required->accept(['array', ['null', 'zero'], 'empty']))->toBeTrue()
            ->and($seen)->toBe(['array', 'null', 'zero', 'empty'])
            ->and($required->accept(['array', ['reject']]))->toBeFalse()
            ->and($required->accept(['array', new stdClass()]))->toBeFalse()
            ->and($required->accept('array'))->toBeFalse()
            ->and($forced->accept('array'))->toBeTrue()
            ->and($forced->accept('reject'))->toBeFalse()
            ->and($forced->accept(new stdClass()))->toBeFalse();
    }
});

it('propagates the original callback exception without processing subsequent leaves', function (): void {
    $failure = new DomainException('callback failure', 42);
    $seen = [];
    $filter = new FilterVarFilter(FILTER_CALLBACK, [
        'flags' => FILTER_REQUIRE_ARRAY,
        'options' => static function (string $value) use ($failure, &$seen): bool {
            $seen[] = $value;
            if ($value === 'fail') {
                throw $failure;
            }

            return true;
        },
    ]);

    $observed = null;
    try {
        $filter->accept(['before', ['fail', 'unvisited'], 'after']);
    } catch (Throwable $error) {
        $observed = $error;
    }

    expect($observed)->toBe($failure)
        ->and($seen)->toBe(['before', 'fail']);
});

it('preserves native callback argument coercion and input order in array modes', function (): void {
    $seen = [];
    $callback = static function (int $value) use (&$seen): array|false {
        $seen[] = $value;

        return $value === 42 ? [false] : false;
    };
    $scalar = new FilterVarFilter(FILTER_CALLBACK, ['options' => $callback]);
    $array = $scalar->withOptions(['flags' => FILTER_REQUIRE_ARRAY, 'options' => $callback]);
    $forced = $scalar->withOptions(['flags' => FILTER_FORCE_ARRAY, 'options' => $callback]);

    expect($scalar->accept('42'))->toBeTrue()
        ->and($array->accept(['42', ['42']]))->toBeTrue()
        ->and($forced->accept('42'))->toBeTrue()
        ->and($array->accept(['42', '43']))->toBeFalse()
        ->and($seen)->toBe([42, 42, 42, 42, 42, 43]);

    expect(fn() => $array->accept(['not-an-int']))->toThrow(TypeError::class);
});
