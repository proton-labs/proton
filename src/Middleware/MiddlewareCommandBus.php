<?php

declare(strict_types=1);

namespace Proton\Middleware;

use Proton\Command\Command;
use Proton\Command\CommandBus;

final readonly class MiddlewareCommandBus implements CommandBus
{
    /** @var list<CommandMiddleware> */
    private array $middlewares;

    public function __construct(
        private CommandBus $innerBus,
        CommandMiddleware ...$middlewares,
    ) {
        $this->middlewares = array_values($middlewares);
    }

    public function dispatch(Command $command): void
    {
        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            static fn (callable $next, CommandMiddleware $middleware): callable =>
                static function (Command $cmd) use ($middleware, $next): void {
                    $middleware->handle($cmd, $next);
                },
            $this->innerBus->dispatch(...),
        );

        $pipeline($command);
    }
}
