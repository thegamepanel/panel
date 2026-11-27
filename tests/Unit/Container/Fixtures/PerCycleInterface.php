<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\PerCycle;

/**
 * A fixture abstract declaring the 'Cycle' lifetime, implemented by a concrete
 * class declaring a different one.
 */
#[PerCycle]
interface PerCycleInterface
{
}
