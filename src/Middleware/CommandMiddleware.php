<?php

declare(strict_types=1);

namespace Proton\Middleware;

use Proton\Command\Command;

interface CommandMiddleware
{
    /**
     * @param callable(Command): void $next
     */
    public function handle(Command $command, callable $next): void;
}
