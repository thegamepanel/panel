<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Attributes\Provide;
use Engine\Container\Contracts\Provider;

/**
 * A fixture taking a provider of an abstract class with no binding, which exists
 * but cannot be constructed.
 */
class ClassWithAbstractProvider
{
    /**
     * @param Provider<AbstractClassWithProperty> $provider
     */
    public function __construct(
        #[Provide(AbstractClassWithProperty::class)] public readonly Provider $provider,
    ) {
    }
}
