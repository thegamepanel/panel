<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\PerCycle;
use Engine\Container\Contracts\Disposable;

/**
 * A disposable 'Cycle' fixture that eagerly depends on another, so its dependency is
 * constructed, and appended to the disposal list, before it.
 */
#[PerCycle]
class DisposableCycleParent implements Disposable
{
    public function __construct(
        public readonly DisposableCycleClass $child,
    ) {
    }

    public function dispose(): void
    {
        DisposalLog::$entries[] = self::class;
    }
}
