<?php
declare(strict_types=1);

namespace Engine\Container\Exceptions;

use Engine\Container\Contracts\ContainerException;
use Engine\Support\Lifetime;
use LogicException;

final class LifetimeException extends LogicException implements ContainerException
{
    /**
     * @param class-string $class
     * @param Lifetime     $lifetime
     *
     * @return self
     */
    public static function instanceBinding(string $class, Lifetime $lifetime): self
    {
        return new self(sprintf(
            'The binding for "%s" holds an instance, so cannot declare the "%s" lifetime',
            $class,
            $lifetime->name,
        ));
    }

    /**
     * @param class-string $class
     *
     * @return self
     */
    public static function bothAttributes(string $class): self
    {
        return new self(sprintf(
            'The class "%s" cannot declare both the "%s" and "%s" lifetimes',
            $class,
            Lifetime::Process->name,
            Lifetime::Cycle->name,
        ));
    }

    /**
     * @param class-string $class
     * @param Lifetime     $lifetime
     * @param class-string $concrete
     * @param Lifetime     $concreteLifetime
     *
     * @return self
     */
    public static function differentLifetimes(
        string   $class,
        Lifetime $lifetime,
        string   $concrete,
        Lifetime $concreteLifetime,
    ): self {
        return new self(sprintf(
            'The class "%s" declares the "%s" lifetime, but its concrete class "%s" declares "%s"',
            $class,
            $lifetime->name,
            $concrete,
            $concreteLifetime->name,
        ));
    }

    public static function cycleAlreadyOpen(): self
    {
        return new self('Cannot open a cycle while one is already open');
    }

    public static function noCycleOpen(): self
    {
        return new self('Cannot close a cycle when none is open');
    }

    /**
     * @param class-string $class
     *
     * @return self
     */
    public static function noCycleToResolve(string $class): self
    {
        return new self(sprintf(
            'Cannot resolve "%s" with the "%s" lifetime when no cycle is open',
            $class,
            Lifetime::Cycle->name,
        ));
    }

    /**
     * @param class-string $class
     *
     * @return self
     */
    public static function cycleClosing(string $class): self
    {
        return new self(sprintf(
            'Cannot resolve "%s" with the "%s" lifetime while the cycle is closing',
            $class,
            Lifetime::Cycle->name,
        ));
    }

    /**
     * @param class-string $class
     *
     * @return self
     */
    public static function disposerWithoutCycle(string $class): self
    {
        return new self(sprintf(
            'The binding for "%s" declares a disposal callback, so must declare the "%s" lifetime',
            $class,
            Lifetime::Cycle->name,
        ));
    }
}
