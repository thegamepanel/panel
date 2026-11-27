<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Contracts\Disposable;

/**
 * A disposable fixture with no lifetime attribute, so it is 'Transient' when unbound,
 * and a closing cycle must not dispose of it.
 */
class DisposableTransientClass implements Disposable
{
    public function dispose(): void
    {
        DisposalLog::$entries[] = self::class;
    }
}
