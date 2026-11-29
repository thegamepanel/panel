<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\Lazy;

/**
 * A fixture class whose constructor requires {@see LazyParameterCircularSecond} through a
 * parameter marked {@see Lazy}, which requires this class in turn. Used to test that a lazy
 * parameter breaks a circular dependency.
 */
class LazyParameterCircularFirst
{
    public function __construct(
        #[Lazy] public readonly LazyParameterCircularSecond $second,
    ) {
    }
}
