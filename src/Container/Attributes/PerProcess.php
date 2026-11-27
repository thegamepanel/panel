<?php
declare(strict_types=1);

namespace Engine\Container\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PerProcess
{
}
