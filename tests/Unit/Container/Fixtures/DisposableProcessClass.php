<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\PerProcess;
use Engine\Container\Contracts\Disposable;

/**
 * A disposable 'Process' fixture, which a closing cycle must not dispose of.
 */
#[PerProcess]
class DisposableProcessClass implements Disposable
{
    public function dispose(): void
    {
        DisposalLog::$entries[] = self::class;
    }
}
