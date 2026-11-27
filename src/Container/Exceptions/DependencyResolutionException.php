<?php
declare(strict_types=1);

namespace Engine\Container\Exceptions;

use Engine\Container\Contracts\ContainerException;
use RuntimeException;
use Throwable;

final class DependencyResolutionException extends RuntimeException implements ContainerException
{
    public static function cannotResolve(string $type, ?Throwable $previous = null): self
    {
        return new self(sprintf(
            'Cannot resolve a dependency of type "%s".',
            $type,
        ), previous: $previous);
    }

    public static function intersection(string $type, ?Throwable $previous = null): self
    {
        return new self(sprintf(
            'Cannot resolve the intersection dependency "%s".',
            $type,
        ), previous: $previous);
    }

    public static function intersectionNoBinding(string $type, ?Throwable $previous = null): self
    {
        return new self(sprintf(
            'Cannot resolve the intersection dependency "%s" without a binding.',
            $type,
        ), previous: $previous);
    }

    public static function union(string $type, ?Throwable $previous = null): self
    {
        return new self(sprintf(
            'Cannot resolve the union dependency "%s".',
            $type,
        ), previous: $previous);
    }

    public static function ghost(string $type): self
    {
        return new self(sprintf(
            'Cannot create a ghost object for "%s".',
            $type,
        ));
    }

    public static function provider(string $class): self
    {
        return new self(sprintf(
            'Cannot provide "%s", as it has no binding and cannot be constructed.',
            $class,
        ));
    }

    public static function namedAndQualified(): self
    {
        return new self(
            'Cannot resolve a dependency using both a name and a qualifier.',
        );
    }

    public static function parameter(string $parameter, string $function, ?Throwable $previous = null): self
    {
        return new self(
            sprintf(
                'Cannot resolve the parameter "$%s" of "%s".',
                $parameter,
                $function,
            ),
            previous: $previous,
        );
    }

    /**
     * @param class-string $class
     * @param class-string $instance
     *
     * @return self
     */
    public static function proxy(string $class, string $instance): self
    {
        return new self(sprintf(
            'Cannot initialise the lazy proxy for "%s" with an instance of "%s".',
            $class,
            $instance,
        ));
    }
}
