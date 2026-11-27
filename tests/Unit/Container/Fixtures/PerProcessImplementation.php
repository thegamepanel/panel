<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\PerProcess;

/**
 * A fixture concrete class declaring the 'Process' lifetime while its abstract,
 * {@see PerCycleInterface}, declares 'Cycle'.
 */
#[PerProcess]
class PerProcessImplementation implements PerCycleInterface
{
}
