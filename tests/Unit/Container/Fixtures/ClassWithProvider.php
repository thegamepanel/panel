<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\Provide;
use Engine\Container\Contracts\Provider;

/**
 * A fixture taking a provider of a 'Cycle' class, as a longer-lived object would.
 */
class ClassWithProvider
{
    /**
     * @param Provider<PerCycleClass> $provider
     */
    public function __construct(
        #[Provide(PerCycleClass::class)] public readonly Provider $provider,
    ) {
    }
}
