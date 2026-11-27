<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\Lazy;
use Engine\Container\Attributes\PerCycle;

/**
 * A fixture class that is both lazy and 'Cycle', so it resolves to a lazy proxy whose
 * initialisation is subject to the cycle guard. The typed property lets PHP produce a
 * real uninitialised proxy.
 */
#[Lazy, PerCycle]
class LazyCycleClass
{
    public string $value = 'initialised';
}
