<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\Lazy;
use Engine\Container\Attributes\PerCycle;

/**
 * A fixture class that is both lazy and 'Cycle' but has no properties, so it is given no
 * lazy proxy and is resolved eagerly, subject to the cycle guard.
 */
#[Lazy, PerCycle]
class LazyCycleClassWithoutProperties
{
}
