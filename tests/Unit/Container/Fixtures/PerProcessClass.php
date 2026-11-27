<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\PerProcess;

/**
 * A fixture class declaring the 'Process' lifetime with {@see PerProcess}.
 */
#[PerProcess]
class PerProcessClass
{
}
