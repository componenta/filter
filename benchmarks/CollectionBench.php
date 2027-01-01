<?php

declare(strict_types=1);

namespace Componenta\Filter\Benchmarks;

use Componenta\Filter\IntFilter;
use Componenta\Filter\MergingFilter;
use Componenta\Filter\PercentageFilter;
use Componenta\Filter\RecursiveFilter;
use Componenta\Filter\StringFilter;
use Componenta\Filter\UniqueFilter;
use PhpBench\Attributes as Bench;

#[Bench\BeforeMethods('setUp')]
#[Bench\ParamProviders('provideSizes')]
#[Bench\Revs(1)]
#[Bench\Iterations(5)]
final class CollectionBench
{
    private array $values;
    private array $mixed;
    private array $duplicates;
    private MergingFilter $merged;
    private PercentageFilter $percentage;
    private PercentageFilter $precisePercentage;

    public function provideSizes(): iterable
    {
        yield 'small' => ['size' => 100];
        yield 'medium' => ['size' => 1000];
        yield 'large' => ['size' => 10000];
    }

    public function setUp(array $params): void
    {
        $this->values = range(1, $params['size']);
        $this->mixed = [];
        $this->duplicates = [];

        foreach ($this->values as $value) {
            $this->mixed[] = $value;
            $this->mixed[] = (string) $value;
            $this->duplicates[] = $value;
            $this->duplicates[] = $value;
        }

        $this->percentage = new PercentageFilter(29.5, $this->values);
        $this->precisePercentage = new PercentageFilter(29.512345678901234, $this->values);
        $this->merged = (new MergingFilter(new IntFilter(), new StringFilter()))
            ->withIterable(self::generator($this->mixed));

        // Expected prefix lengths are the floors of the three decimal percentages.
        [$integer, $ordinary, $precise] = match ($params['size']) {
            100 => [29, 29, 29],
            1000 => [290, 295, 295],
            10000 => [2900, 2950, 2951],
        };
        $values = range(1, $params['size']);
        $merged = [...$values, ...array_map('strval', $values)];
        $expectations = [
            'benchArrayFilter' => $values,
            'benchGeneratorFilter' => $values,
            'benchUniqueDistinct' => $values,
            'benchUniqueDuplicates' => $values,
            'benchPercentageInteger' => range(1, $integer),
            'benchPercentageArray' => range(1, $ordinary),
            'benchPercentageArrayRepeated' => range(1, $ordinary),
            'benchPercentageGenerator' => range(1, $ordinary),
            'benchPercentageHighPrecision' => range(1, $precise),
            'benchPercentageHighPrecisionRepeated' => range(1, $precise),
            'benchRecursive' => [...$values, ...$values],
            'benchReplayCold' => $merged,
            'benchReplayHot' => $merged,
        ];
        foreach ($expectations as $subject => $expected) {
            if ($this->$subject() !== $expected) {
                throw new \RuntimeException("Incorrect $subject result for size {$params['size']}.");
            }
        }
        // The first pass filled the replay buffers. Check the cached reads too.
        foreach (['benchReplayHot', 'benchPercentageArrayRepeated', 'benchPercentageHighPrecisionRepeated'] as $subject) {
            if ($this->$subject() !== $expectations[$subject]) {
                throw new \RuntimeException("Incorrect repeated $subject result for size {$params['size']}.");
            }
        }
    }

    public function benchArrayFilter(): array
    {
        return (new IntFilter($this->mixed))->toArray();
    }

    public function benchGeneratorFilter(): array
    {
        return (new IntFilter(self::generator($this->mixed)))->toArray();
    }

    public function benchUniqueDistinct(): array
    {
        return (new UniqueFilter($this->values))->toArray();
    }

    public function benchUniqueDuplicates(): array
    {
        return (new UniqueFilter($this->duplicates))->toArray();
    }

    public function benchPercentageArray(): array
    {
        return (new PercentageFilter(29.5, $this->values))->toArray();
    }

    #[Bench\Revs(20)]
    public function benchPercentageArrayRepeated(): array
    {
        return $this->percentage->toArray();
    }

    public function benchPercentageInteger(): array
    {
        return (new PercentageFilter(29, $this->values))->toArray();
    }

    public function benchPercentageHighPrecision(): array
    {
        return (new PercentageFilter(29.512345678901234, $this->values))->toArray();
    }

    #[Bench\Revs(20)]
    public function benchPercentageHighPrecisionRepeated(): array
    {
        return $this->precisePercentage->toArray();
    }

    public function benchPercentageGenerator(): array
    {
        return (new PercentageFilter(29.5, self::generator($this->values)))->toArray();
    }

    public function benchRecursive(): array
    {
        return (new RecursiveFilter(new IntFilter(), iterable: [$this->mixed, [$this->mixed]]))->toArray();
    }

    public function benchReplayCold(): array
    {
        return (new MergingFilter(new IntFilter(), new StringFilter()))
            ->withIterable(self::generator($this->mixed))
            ->toArray();
    }

    public function benchReplayHot(): array
    {
        return $this->merged->toArray();
    }

    private static function generator(array $values): \Generator
    {
        yield from $values;
    }
}
