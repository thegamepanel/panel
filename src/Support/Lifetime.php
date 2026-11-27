<?php
declare(strict_types=1);

namespace Engine\Support;

enum Lifetime: string
{
    case Cycle = 'cycle';

    case Process = 'process';

    case Transient = 'transient';
}
