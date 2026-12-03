<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\Lazy;

/**
 * A fixture class decorated with {@see Lazy} but with no properties, so it is given no lazy
 * proxy and is resolved eagerly.
 */
#[Lazy]
class LazyClassWithoutProperties
{
}
