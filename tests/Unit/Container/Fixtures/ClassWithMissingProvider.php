<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\Provide;
use Engine\Container\Contracts\Provider;

/**
 * A fixture taking a provider of a class that does not exist.
 */
class ClassWithMissingProvider
{
    /**
     * @param Provider<object> $provider
     */
    public function __construct(
        #[Provide('Tests\Unit\Container\Fixtures\MissingClass')] public readonly Provider $provider,
    ) {
    }
}
