<?php
declare(strict_types=1);

namespace Engine\Container\Attributes;

use Attribute;
use Engine\Container\Contracts\Resolvable;

/**
 * @template TProvided of object
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class Provide implements Resolvable
{
    /**
     * @param class-string<TProvided> $class
     */
    public function __construct(
        public string $class,
    ) {
    }
}
