<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\PerCycle;
use Engine\Container\Attributes\PerProcess;

/**
 * A fixture class carrying both lifetime attributes, which the container rejects.
 */
#[PerCycle, PerProcess]
class BothLifetimesClass
{
}
