<?php
declare(strict_types=1);

namespace Engine\Container\Contracts;

/**
 * @template TProvided of object
 */
interface Provider
{
    /**
     * @return TProvided
     */
    public function get(): object;
}
