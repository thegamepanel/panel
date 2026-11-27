<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\Provide;
use Engine\Container\Contracts\Provider;

/**
 * A fixture taking a provider of an interface with no binding, which cannot be
 * constructed.
 */
class ClassWithUnprovidableProvider
{
    /**
     * @param Provider<AbstractInterface> $provider
     */
    public function __construct(
        #[Provide(AbstractInterface::class)] public readonly Provider $provider,
    ) {
    }
}
