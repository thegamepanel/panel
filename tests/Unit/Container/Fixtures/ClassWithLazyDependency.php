<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\Lazy;

/**
 * A fixture class whose constructor declares a parameter decorated with {@see Lazy}, to
 * support testing that the container resolves that dependency as a lazy proxy.
 */
class ClassWithLazyDependency
{
    public function __construct(
        #[Lazy] public readonly ClassWithProperty $dependency,
    ) {
    }
}
