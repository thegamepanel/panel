<?php
declare(strict_types=1);

namespace Engine\Container;

use Engine\Container\Contracts\Provider;
use Engine\Container\Contracts\Qualifier;

/**
 * @template TProvided of object
 *
 * @implements Provider<TProvided>
 */
final readonly class ContainerProvider implements Provider
{
    /**
     * @param Container               $container
     * @param class-string<TProvided> $class
     * @param string|null             $name
     * @param Qualifier|null          $qualifier
     *
     * @return static
     */
    public static function make(
        Container  $container,
        string     $class,
        ?string    $name = null,
        ?Qualifier $qualifier = null,
    ): self {
        $resolution = Resolution::for($class);

        if ($name !== null) {
            $resolution = $resolution->named($name);
        }

        if ($qualifier !== null) {
            $resolution = $resolution->qualifiedBy($qualifier);
        }

        /** @var self<TProvided> */
        return new self($container, $resolution);
    }

    /**
     * @param Container             $container
     * @param Resolution<TProvided> $resolution
     */
    public function __construct(
        private Container  $container,
        private Resolution $resolution,
    ) {
    }

    /**
     * @return TProvided
     */
    public function get(): object
    {
        return $this->container->resolve($this->resolution);
    }
}
