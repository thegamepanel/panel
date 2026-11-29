<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

/**
 * A fixture class resolved as a lazy proxy by {@see LazyParameterCircularFirst}, whose
 * constructor requires that class.
 */
class LazyParameterCircularSecond
{
    public function __construct(
        public readonly LazyParameterCircularFirst $first,
    ) {
    }
}
