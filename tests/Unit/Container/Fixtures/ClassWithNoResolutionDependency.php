<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\NoResolution;

/**
 * A fixture class whose constructor declares a parameter decorated with
 * {@see NoResolution}, with a default, to support testing that the parameter takes its
 * default rather than being resolved when no argument is supplied.
 */
class ClassWithNoResolutionDependency
{
    public function __construct(
        #[NoResolution] public readonly ?ClassWithMethods $dependency = null,
    ) {
    }
}
