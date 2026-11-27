<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\PerCycle;

/**
 * A fixture class declaring the 'Cycle' lifetime with {@see PerCycle}.
 */
#[PerCycle]
class PerCycleClass
{
}
