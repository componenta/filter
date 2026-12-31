<?php

declare(strict_types=1);

use Componenta\Filter\AnyClassFilter;
use Componenta\Filter\CallbackFilter;
use Componenta\Filter\ConcreteClassFilter;
use Componenta\Filter\EqualsFilter;
use Componenta\Filter\InstanceofFilter;
use Componenta\Filter\NotFilter;
use Componenta\Filter\OneOfFilter;
use Componenta\Filter\RecursiveFilter;
use Componenta\Filter\ReflectionAttributeFilter;
use Componenta\Filter\ReflectionImplementingFilter;
use Componenta\Filter\ReflectionSubclassFilter;
use Componenta\Filter\SubclassFilter;

it('distinguishes an exact class from its descendants after replacing a class constraint', function (): void {
    $parent = new RuntimeException();
    $child = new OverflowException();
    $other = new LogicException();
    $items = [$parent, $child, $other];
    $exact = new ConcreteClassFilter(LogicException::class, $items);
    $family = new InstanceofFilter(LogicException::class, $items);
    $descendants = new SubclassFilter(LogicException::class, $items);

    $runtime = $exact->withClassName(RuntimeException::class);
    $allRuntime = $family->withClassName(RuntimeException::class);
    $derived = $descendants->withParentClass(RuntimeException::class);

    expect($runtime->getClassName())->toBe(RuntimeException::class)
        ->and(iterator_to_array($runtime))->toBe([$parent])
        ->and($allRuntime->getClassName())->toBe(RuntimeException::class)
        ->and(iterator_to_array($allRuntime))->toBe([$parent, $child])
        ->and($derived->getParentClass())->toBe(RuntimeException::class)
        ->and(iterator_to_array($derived))->toBe([1 => $child])
        ->and(iterator_to_array($exact))->toBe([2 => $other])
        ->and(iterator_to_array($family))->toBe([2 => $other])
        ->and(iterator_to_array($descendants))->toBe([]);
});

it('replaces the full list of exact class names', function (): void {
    $one = new ArrayObject();
    $two = new stdClass();
    $base = new AnyClassFilter([ArrayObject::class], [$one, $two]);
    $copy = $base->withAllowedClasses(['preferred' => stdClass::class]);

    expect($copy->getAllowedClasses())->toBe(['preferred' => stdClass::class])
        ->and(iterator_to_array($copy))->toBe([1 => $two])
        ->and(iterator_to_array($base))->toBe([$one]);
});

it('switches reflection constraints between a class and an interface', function (): void {
    $error = new ReflectionClass(RuntimeException::class);
    $list = new ReflectionClass(ArrayObject::class);
    $items = [$error, $list];
    $extends = new ReflectionSubclassFilter(Exception::class, $items);
    $implements = new ReflectionImplementingFilter(Throwable::class, $items);
    $byParent = $extends->withParentClass(Countable::class);
    $byInterface = $implements->withInterfaceName(Countable::class);

    expect($byParent->getParentClass())->toBe(Countable::class)
        ->and(iterator_to_array($byParent))->toBe([1 => $list])
        ->and($byInterface->getInterfaceName())->toBe(Countable::class)
        ->and(iterator_to_array($byInterface))->toBe([1 => $list])
        ->and(iterator_to_array($extends))->toBe([$error])
        ->and(iterator_to_array($implements))->toBe([$error]);
});

it('selects only declarations bearing the replacement attribute', function (): void {
    $marked = new ReflectionFunction(#[Deprecated] static function (): void {});
    $plain = new ReflectionFunction(static function (): void {});
    $base = new ReflectionAttributeFilter(Attribute::class, [$plain, $marked]);
    $copy = $base->withAttributeName(Deprecated::class);

    expect($copy->getAttributeName())->toBe(Deprecated::class)
        ->and(iterator_to_array($copy))->toBe([1 => $marked])
        ->and(iterator_to_array($base))->toBe([]);
});

it('passes original keys to a replacement callback and its negation', function (): void {
    $left = new CallbackFilter(static fn ($value, $key) => $key === 'left', ['left' => 1, 'right' => 1]);
    $right = $left->withCallback(static fn ($value, $key) => $key === 'right');
    $notLeft = new NotFilter($left, ['left' => 1, 'right' => 1]);
    $notRight = $notLeft->withFilter($right);

    expect(iterator_to_array($right))->toBe(['right' => 1])
        ->and(iterator_to_array($left))->toBe(['left' => 1])
        ->and($notRight->getFilter())->toBe($right)
        ->and(iterator_to_array($notRight))->toBe(['left' => 1])
        ->and(iterator_to_array($notLeft))->toBe(['right' => 1]);
});

it('combines alternatives as a predicate or a bound collection without duplicate matches', function (): void {
    $one = new EqualsFilter(1);
    $two = new EqualsFilter(2);
    $predicate = OneOfFilter::create($one, $two);
    $collection = OneOfFilter::from([0, 1, 2, 3], $one, $two, $one);

    expect($predicate->accept(2))->toBeTrue()
        ->and($predicate->accept(3))->toBeFalse()
        ->and(iterator_to_array($collection))->toBe([1 => 1, 2 => 2]);
});

it('keeps the depth limit and keyed nesting when replacing a recursive predicate', function (): void {
    $items = ['group' => ['a' => 1, 'b' => 2]];
    $base = new RecursiveFilter(new EqualsFilter(1), true, $items, maxDepth: 1);
    $two = new EqualsFilter(2);
    $copy = $base->withFilter($two);

    expect($copy->getFilter())->toBe($two)
        ->and($copy->isYieldNestedAsArray())->toBeTrue()
        ->and($copy->getMaxDepth())->toBe(1)
        ->and(iterator_to_array($copy))->toBe(['group' => ['b' => 2]])
        ->and(iterator_to_array($base))->toBe(['group' => ['a' => 1]])
        ->and(fn () => iterator_to_array($copy->withIterable([[[2]]])))->toThrow(OverflowException::class);
});
