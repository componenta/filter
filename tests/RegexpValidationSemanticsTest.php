<?php

declare(strict_types=1);

use Componenta\Filter\FilterVarFilter;
use Componenta\Filter\RegexFilter;

it('rejects runtime matching failures without confusing them with invalid pattern syntax', function (string $pattern, string $subject): void {
    $regex = new RegexFilter($pattern);
    $native = new FilterVarFilter(
        FILTER_VALIDATE_REGEXP,
        ['options' => ['regexp' => $pattern]],
    );

    expect($regex->accept($subject))->toBeFalse()
        ->and($native->accept($subject))->toBeFalse();
})->with([
    'runtime error on a non-empty subject' => ['~^(?(?=.) (?R) | )$~x', 'x'],
    'runtime error even on an empty subject' => ['~(*LIMIT_MATCH=0).*~', ''],
]);

it('rejects malformed UTF-8 but continues accepting valid matches with the same pattern', function (): void {
    $pattern = '~^.*$~u';
    $regex = new RegexFilter($pattern);
    $native = new FilterVarFilter(FILTER_VALIDATE_REGEXP, ['options' => ['regexp' => $pattern]]);

    foreach ([$regex, $native] as $filter) {
        expect($filter->accept('valid'))->toBeTrue()
            ->and($filter->accept("\xff"))->toBeFalse()
            ->and($filter->accept('valid again'))->toBeTrue();
    }
});
