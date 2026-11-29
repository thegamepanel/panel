<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

use Engine\Container\Container;
use Engine\Container\Contracts\Resolver;
use Engine\Container\Dependency;

/**
 * A fixture resolver that resolves nothing, to support testing the registration and
 * construction of a resolver other than the default.
 *
 * @implements Resolver<TestResolvable>
 */
class TestResolver implements Resolver
{
    public function resolve(Dependency $dependency, Container $container, array $arguments = []): mixed
    {
        return null;
    }
}
