<?php
declare(strict_types=1);

namespace Engine\Container\Resolvers;

use Engine\Container\Container;
use Engine\Container\ContainerProvider;
use Engine\Container\Contracts\Resolver;
use Engine\Container\Dependency;
use Engine\Container\Exceptions\DependencyResolutionException;
use Engine\Container\ReflectionHelper;

/**
 * @implements \Engine\Container\Contracts\Resolver<\Engine\Container\Attributes\Provide<object>>
 */
final class ProviderResolver implements Resolver
{
    /**
     * Resolve a dependency to a provider of the class its attribute names,
     * by the dependency's name or qualifier.
     *
     * @template TType of mixed
     *
     * @param \Engine\Container\Dependency<TType, *, \Engine\Container\Attributes\Provide<object>> $dependency
     * @param Container            $container
     * @param array<string, mixed> $arguments
     *
     * @return TType
     */
    public function resolve(Dependency $dependency, Container $container, array $arguments = []): mixed
    {
        $class = $dependency->resolvable->class;

        // The provided class is checked now, without being resolved, so a
        // broken binding fails when the consuming class is built rather than
        // on the first call to get().
        $binding = $container->findBinding($class, $dependency->name, $dependency->qualifier);

        if ($binding === null && (! class_exists($class) || ! ReflectionHelper::getClassReflector($class)->isInstantiable())) {
            throw DependencyResolutionException::provider($class);
        }

        /** @var TType&ContainerProvider<object> $provider */
        $provider = ContainerProvider::make($container, $class, $dependency->name?->name, $dependency->qualifier);

        return $provider;
    }
}
