<?php
declare(strict_types=1);

namespace Engine\Container\Contracts;

interface Disposable
{
    public function dispose(): void;
}
