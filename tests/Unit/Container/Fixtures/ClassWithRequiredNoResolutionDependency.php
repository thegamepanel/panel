<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\NoResolution;

/**
 * A fixture class whose constructor declares a parameter decorated with
 * {@see NoResolution}, with no default, to support testing that the parameter has to be
 * supplied as an argument.
 */
class ClassWithRequiredNoResolutionDependency
{
    public function __construct(
        #[NoResolution] public readonly ClassWithMethods $dependency,
    ) {
    }
}
