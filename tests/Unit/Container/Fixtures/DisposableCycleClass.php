<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\PerCycle;
use Engine\Container\Contracts\Disposable;

/**
 * A disposable 'Cycle' fixture that logs its disposal.
 */
#[PerCycle]
class DisposableCycleClass implements Disposable
{
    public function dispose(): void
    {
        DisposalLog::$entries[] = self::class;
    }
}
