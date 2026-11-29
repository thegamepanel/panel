<?php
declare(strict_types=1);

namespace Engine\Container\Exceptions;

use Engine\Container\Attributes\NoResolution;
use Engine\Container\Contracts\ContainerException;
use InvalidArgumentException;

final class UnresolvableClassException extends InvalidArgumentException implements ContainerException
{
    public static function make(string $class): self
    {
        return new self(sprintf(
            'The class %s is marked with \'%s\', so cannot be resolved automatically.',
            $class,
            NoResolution::class,
        ));
    }

    /**
     * Used when a parameter marked with 'NoResolution' has no default and is
     * not supplied as an argument.
     *
     * @param string $parameter
     *
     * @return self
     */
    public static function parameter(string $parameter): self
    {
        return new self(sprintf(
            'The parameter "$%s" is marked with \'%s\', so must be supplied as an argument.',
            $parameter,
            NoResolution::class,
        ));
    }
}
