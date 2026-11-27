<?php
declare(strict_types=1);

namespace Engine\Container\Exceptions;

use Engine\Container\Contracts\ContainerException;
use RuntimeException;
use Throwable;

final class DisposalException extends RuntimeException implements ContainerException
{
    /**
     * @param non-empty-list<Throwable> $failures
     *
     * @return self
     */
    public static function make(array $failures): self
    {
        return new self($failures);
    }

    /**
     * Every failure thrown while disposing of the cycle's instances.
     *
     * @var non-empty-list<Throwable>
     */
    public readonly array $failures;

    /**
     * @param non-empty-list<Throwable> $failures
     */
    private function __construct(array $failures)
    {
        parent::__construct(
            sprintf('%d disposal(s) failed while closing the cycle', count($failures)),
            previous: $failures[0],
        );

        $this->failures = $failures;
    }
}
