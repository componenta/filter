<?php

declare(strict_types=1);

use Componenta\Filter\AnyClassFilter;
use Componenta\Filter\ArrayDiffFilter;
use Componenta\Filter\ArrayIntersectFilter;
use Componenta\Filter\EqualsAnyFilter;
use Componenta\Filter\NotEqualsAnyFilter;
use Componenta\Filter\InArrayFilter;
use Componenta\Filter\ExcludeFilter;
use Componenta\Filter\FileExtensionFilter;
use Componenta\Filter\InstanceofAnyFilter;
use Componenta\Filter\KeyExcludeFilter;
use Componenta\Filter\KeyInFilter;
use Componenta\Filter\ReflectionConcreteClassFilter;
use Componenta\Filter\StringEqualsAnyFilter;

it('rejects non-string values in string equality configuration', function (): void {
    new StringEqualsAnyFilter(['valid', new stdClass()]);
})->throws(InvalidArgumentException::class);

it('rejects non-string file extensions', function (): void {
    new FileExtensionFilter(['txt', []]);
})->throws(InvalidArgumentException::class);

it('rejects non-string class names in instanceof configuration', function (): void {
    new InstanceofAnyFilter([stdClass::class, []]);
})->throws(InvalidArgumentException::class);

it('rejects non-string concrete class allow-list values', function (): void {
    new AnyClassFilter([stdClass::class, new stdClass()]);
})->throws(InvalidArgumentException::class);

it('rejects non-string reflection class allow-list values', function (): void {
    new ReflectionConcreteClassFilter([stdClass::class, []]);
})->throws(InvalidArgumentException::class);

it('rejects values that cannot be iterable keys in key allow-lists', function (): void {
    new KeyInFilter(['valid', 1, null, []]);
})->throws(InvalidArgumentException::class);

it('rejects values that cannot be iterable keys in key deny-lists', function (): void {
    new KeyExcludeFilter(['valid', new stdClass()]);
})->throws(InvalidArgumentException::class);


it('preserves public list configuration and independently replaces its top-level slots', function (
    string $class,
    string $getter,
    string $setter,
    array $original,
    array $replacement,
): void {
    // All original keys, order, duplicates and types are part of the exposed
    // configuration, even when they do not affect membership.
    $filter = new $class($original);
    expect($filter->$getter())->toBe($original);

    $changed = $filter->$setter($replacement);
    expect($changed->$getter())->toBe($replacement)
        ->and($filter->$getter())->toBe($original);

    $returned = $changed->$getter();
    $returned['first'] = 'caller-owned';
    expect($changed->$getter())->toBe($replacement);
})->with([
    'instanceof classes' => [InstanceofAnyFilter::class, 'getClassNames', 'withClassNames',
        ['first' => stdClass::class, 7 => ArrayObject::class], ['first' => ArrayObject::class]],
    'reflection concrete classes' => [ReflectionConcreteClassFilter::class, 'getAllowedClassNames', 'withAllowedClassNames',
        ['first' => stdClass::class, 7 => ArrayObject::class], ['first' => ArrayObject::class]],
    'equals any' => [EqualsAnyFilter::class, 'getExpected', 'withExpected',
        ['first' => 1, 7 => '1', 'again' => 1], ['first' => false]],
    'not equals any' => [NotEqualsAnyFilter::class, 'getExpected', 'withExpected',
        ['first' => 1, 7 => '1', 'again' => 1], ['first' => false]],
    'allowed values' => [InArrayFilter::class, 'getAllowed', 'withAllowed',
        ['first' => 1, 7 => '1', 'again' => 1], ['first' => false]],
    'excluded values' => [ExcludeFilter::class, 'getExcluded', 'withExcluded',
        ['first' => 1, 7 => '1', 'again' => 1], ['first' => false]],
    'array intersection' => [ArrayIntersectFilter::class, 'getAllowed', 'withAllowed',
        ['first' => 1, 7 => '1', 'again' => 1], ['first' => false]],
    'array difference' => [ArrayDiffFilter::class, 'getExcluded', 'withExcluded',
        ['first' => 1, 7 => '1', 'again' => 1], ['first' => false]],
    'allowed keys' => [KeyInFilter::class, 'getAllowedKeys', 'withAllowedKeys',
        ['first' => 1, 7 => '1', 'empty' => null], ['first' => 'new']],
    'excluded keys' => [KeyExcludeFilter::class, 'getExcludedKeys', 'withExcludedKeys',
        ['first' => 1, 7 => '1', 'empty' => null], ['first' => 'new']],
    'file extensions' => [FileExtensionFilter::class, 'getAllowedExtensions', 'withAllowedExtensions',
        ['first' => 'TXT', 7 => 'txt', 'again' => 'TXT'], ['first' => 'csv']],
    'string values' => [StringEqualsAnyFilter::class, 'getAllowed', 'withAllowed',
        ['first' => 'a', 7 => 'A', 'again' => 'a'], ['first' => 'b']],
]);
