<?php

declare(strict_types=1);

use Componenta\Filter\AbstractCollectionFilter;
use Componenta\Filter\IntFilter;
use Componenta\Filter\MergingFilter;

it('does not open a replay source when a custom filter obtains but has not consumed its cursor', function (): void {
    $source = new class implements IteratorAggregate {
        public int $opens = 0;

        public function getIterator(): Traversable
        {
            $this->opens++;
            return new ArrayIterator([1, 2]);
        }
    };

    $inner = new class extends AbstractCollectionFilter {
        public function withIterable(iterable $iterable): static
        {
            return parent::withIterable($iterable instanceof IteratorAggregate ? $iterable->getIterator() : $iterable);
        }

        public function getIterator(): Generator
        {
            yield from $this->iterable;
        }
    };

    $filter = (new MergingFilter($inner, new IntFilter()))->withIterable($source);
    expect($source->opens)->toBe(0)
        ->and($filter->toArray())->toBe([1, 2, 1, 2])
        ->and($source->opens)->toBe(1);
});

it('preserves the first initialization failure even if releasing the source throws', function (): void {
    $filter = (new MergingFilter(new IntFilter()))->withIterable(new class implements IteratorAggregate {
        public function getIterator(): Traversable
        {
            throw new RuntimeException('Opening failed');
        }

        public function __destruct()
        {
            throw new LogicException('Release failed');
        }
    });

    expect(fn() => $filter->toArray())->toThrow(RuntimeException::class, 'Opening failed')
        ->and(fn() => $filter->toArray())->toThrow(RuntimeException::class, 'Opening failed');
});

it('replays a failure while releasing a successfully opened aggregate', function (): void {
    $filter = (new MergingFilter(new IntFilter()))->withIterable(new class implements IteratorAggregate {
        public function getIterator(): Traversable
        {
            return new ArrayIterator([1]);
        }

        public function __destruct()
        {
            throw new LogicException('Release failed');
        }
    });

    expect(fn() => $filter->toArray())->toThrow(LogicException::class, 'Release failed')
        ->and(fn() => $filter->toArray())->toThrow(LogicException::class, 'Release failed');
});

it('rejects reentrant cursor reads while the aggregate is being opened', function (): void {
    $source = new class implements IteratorAggregate {
        public ?MergingFilter $filter = null;
        public bool $reentrantRejected = false;

        public function getIterator(): Traversable
        {
            try {
                $this->filter->toArray();
            } catch (LogicException $exception) {
                $this->reentrantRejected = true;
            }

            return new ArrayIterator([1, 2]);
        }
    };
    $filter = (new MergingFilter(new IntFilter()))->withIterable($source);
    $source->filter = $filter;

    expect($filter->toArray())->toBe([1, 2])
        ->and($source->reentrantRejected)->toBeTrue()
        ->and($filter->toArray())->toBe([1, 2]);
});

it('retains intermediate aggregate owners until the shared replay source has finished', function (): void {
    $state = (object) ['released' => []];

    $filter = (new MergingFilter(new IntFilter(), new IntFilter()))->withIterable(
        new class($state) implements IteratorAggregate {
            public function __construct(private readonly object $state) {}

            public function getIterator(): Traversable
            {
                return new class($this->state) implements IteratorAggregate {
                    public function __construct(private readonly object $state) {}

                    public function getIterator(): Traversable
                    {
                        // The iterator must not capture the aggregate itself.
                        $state = $this->state;
                        return (static function () use ($state): Generator {
                            if ($state->released !== []) {
                                throw new LogicException('Aggregate released before traversal');
                            }
                            yield 1;
                            if ($state->released !== []) {
                                throw new LogicException('Aggregate released during traversal');
                            }
                            yield 2;
                        })();
                    }

                    public function __destruct()
                    {
                        $this->state->released[] = 'inner';
                    }
                };
            }

            public function __destruct()
            {
                $this->state->released[] = 'outer';
            }
        },
    );

    $cursor = $filter->getIterator();
    expect($state->released)->toBe([])
        ->and($cursor->current())->toBe(1)
        ->and($state->released)->toBe([]);
    $cursor->next();
    expect($cursor->current())->toBe(2)->and($state->released)->toBe([]);
    $cursor->next();
    expect($cursor->current())->toBe(1)
        ->and($state->released)->toBe(['inner', 'outer']);
    expect($filter->toArray())->toBe([1, 2, 1, 2])
        ->and($state->released)->toBe(['inner', 'outer']);
});
