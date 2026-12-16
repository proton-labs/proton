<?php

declare(strict_types=1);

namespace Proton\Middleware;

use Proton\Command\Command;
use Proton\Query\Query;
use Time\Duration;

final readonly class TimingMiddleware implements CommandMiddleware, QueryMiddleware
{
    /**
     * @param callable(Command|Query, Duration): void $onMeasured
     */
    public function __construct(
        private mixed $onMeasured,
    ) {}

    public function handle(Command $command, callable $next): void
    {
        $this->measure($command, $next);
    }

    public function ask(Query $query, callable $next): mixed
    {
        return $this->measure($query, $next);
    }

    /**
     * @template TMessage of Command|Query
     * @param TMessage $message
     * @param callable(TMessage): mixed $next
     */
    private function measure(Command|Query $message, callable $next): mixed
    {
        $start = hrtime(true);

        try {
            return $next($message);
        } finally {
            ($this->onMeasured)($message, Duration::fromNanoseconds(hrtime(true) - $start));
        }
    }
}
