<?php
declare(strict_types=1);

namespace Tests\Unit\Container\Fixtures;

/**
 * Records the order in which fixture instances are constructed and disposed of, so tests
 * can assert which instances a closing cycle disposed of and in what order.
 */
final class DisposalLog
{
    /**
     * @var list<string>
     */
    public static array $entries = [];
}
