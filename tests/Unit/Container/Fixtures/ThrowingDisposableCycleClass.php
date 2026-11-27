<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\PerCycle;
use Engine\Container\Contracts\Disposable;
use RuntimeException;

/**
 * A disposable 'Cycle' fixture whose disposal throws.
 */
#[PerCycle]
class ThrowingDisposableCycleClass implements Disposable
{
    public function dispose(): void
    {
        throw new RuntimeException('Disposal failed');
    }
}
