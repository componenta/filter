<?php

declare(strict_types=1);

use Componenta\Filter\EqualsAnyFilter;
use Componenta\Filter\ExcludeFilter;
use Componenta\Filter\InArrayFilter;
use Componenta\Filter\NotEqualsAnyFilter;
use Componenta\Filter\StringEqualsFilter;

it('uses strict and case-sensitive comparison modes by default', function (): void {
    expect((new EqualsAnyFilter([1]))->accept('1'))->toBeFalse()
        ->and((new EqualsAnyFilter([1], strict: false))->accept('1'))->toBeTrue()
        ->and((new NotEqualsAnyFilter([1]))->accept('1'))->toBeTrue()
        ->and((new NotEqualsAnyFilter([1], strict: false))->accept('1'))->toBeFalse()
        ->and((new InArrayFilter([1]))->accept('1'))->toBeFalse()
        ->and((new InArrayFilter([1], strict: false))->accept('1'))->toBeTrue()
        ->and((new ExcludeFilter([1]))->accept('1'))->toBeTrue()
        ->and((new ExcludeFilter([1], strict: false))->accept('1'))->toBeFalse()
        ->and((new StringEqualsFilter('HELLO'))->accept('hello'))->toBeFalse()
        ->and((new StringEqualsFilter('HELLO', caseSensitive: false))->accept('hello'))->toBeTrue();
});

it('preserves strict membership for mixed values and object identities', function (): void {
    $object = new stdClass();
    $filter = new InArrayFilter(['1', 0.0, false, NAN, $object]);

    expect($filter->accept(1))->toBeFalse()
        ->and($filter->accept(-0.0))->toBeTrue()
        ->and($filter->accept(NAN))->toBeFalse()
        ->and($filter->accept($object))->toBeTrue()
        ->and($filter->accept(clone $object))->toBeFalse();
});
