<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\Lazy;
use Engine\Container\Attributes\PerCycle;
use Engine\Container\Contracts\Disposable;

/**
 * A disposable fixture class that is both lazy and 'Cycle', logging its construction and
 * disposal, so tests can assert what a lazy proxy of it constructs and disposes of. The
 * typed property lets PHP produce a real uninitialised proxy.
 */
#[Lazy, PerCycle]
class LazyDisposableCycleClass implements Disposable
{
    public string $value = 'initialised';

    public function __construct()
    {
        DisposalLog::$entries[] = 'constructed';
    }

    public function dispose(): void
    {
        DisposalLog::$entries[] = 'disposed';
    }
}
