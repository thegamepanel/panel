<?php
declare(strict_types=1);

namespace Engine\Container;

use Engine\Container\Attributes\Named;
use Engine\Container\Contracts\Qualifier;
use Engine\Container\Contracts\Resolvable;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionUnionType;

/**
 * Dependency
 * ----------
 *
 * Represents a dependency that can be resolved by the container, either for a
 * constructor or other method/function.
 *
 * @template TType of mixed
 * @template TQualifier of \Engine\Container\Contracts\Qualifier|null = null
 * @template TResolvable of \Engine\Container\Contracts\Resolvable|null = null
 */
final readonly class Dependency
{
    /**
     * @param string                                                                  $parameter
     * @param ReflectionNamedType|ReflectionUnionType|ReflectionIntersectionType|null $type
     * @param bool                                                                    $optional
     * @param Named|null                                                              $name
     * @param TQualifier                                                              $qualifier
     * @param TResolvable                                                             $resolvable
     * @param bool                                                                    $hasDefault
     * @param TType|null                                                              $default
     * @param bool                                                                    $liminal
     * @param bool                                                                    $lazy
     */
    public function __construct(
        public string                                                                  $parameter,
        public ReflectionIntersectionType|ReflectionNamedType|ReflectionUnionType|null $type,
        public bool                                                                    $optional = false,
        public ?Named                                                                  $name = null,
        public ?Qualifier                                                              $qualifier = null,
        public ?Resolvable                                                             $resolvable = null,
        public bool                                                                    $hasDefault = false,
        public mixed                                                                   $default = null,
        public bool                                                                    $liminal = false,
        public bool                                                                    $lazy = false,
    ) {
    }
}
