<?php

declare(strict_types=1);

namespace Componenta\Filter;

use Componenta\Stdlib\ReplayableIterator;

/**
 * Defers the initialization of a shared replay cache until its first read.
 *
 * @internal
 */
final class ReplayableSource implements \IteratorAggregate
{
    private ?ReplayableIterator $replayable = null;
    private ?\Throwable $failure = null;
    private bool $initializing = false;

    public function __construct(private ?\Traversable $source)
    {
    }

    public function getIterator(): \Traversable
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        if ($this->initializing) {
            throw new \LogicException('Replay source initialization is already in progress');
        }

        if ($this->replayable === null) {
            $this->initialize();
        }

        yield from $this->replayable->cursor();
    }

    private function initialize(): void
    {
        if ($this->initializing) {
            throw new \LogicException('Replay source initialization is already in progress');
        }

        $this->initializing = true;

        try {
            $this->replayable = new ReplayableIterator($this->source);
            $this->source = null;
        } catch (\Throwable $failure) {
            $this->failure = $failure;

            try {
                $this->source = null;
                $this->replayable = null;
            } finally {
                throw $failure;
            }
        } finally {
            if ($this->replayable === null && $this->failure === null) {
                $this->failure = new \LogicException('Replay source initialization was interrupted');
                try {
                    $this->source = null;
                } catch (\Throwable) {
                    // Preserve the interruption as the primary failure.
                }
            }

            $this->initializing = false;
        }
    }
}
