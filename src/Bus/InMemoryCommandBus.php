<?php

declare(strict_types=1);

namespace Proton\Bus;

use Proton\Command\Command;
use Proton\Command\CommandBus;
use Proton\Command\CommandHandler;
use RuntimeException;
use Time\Duration;

final class InMemoryCommandBus implements CommandBus
{
    /** @var array<class-string<Command>, callable(Command): void> */
    private array $handlers = [];

    /**
     * @param class-string<Command> $commandClass
     * @param CommandHandler|callable(Command): void $handler
     */
    public function register(string $commandClass, CommandHandler|callable $handler): void
    {
        $this->handlers[$commandClass] = $handler instanceof CommandHandler
            ? $handler->handle(?)
            : $handler;
    }

    public function dispatch(Command $command): void
    {
        $handler = $this->handlers[$command::class]
            ?? throw new RuntimeException(sprintf('No handler registered for command %s', $command::class));

        $handler($command);
    }

    public function dispatchTimed(Command $command): Duration
    {
        $start = hrtime(true);
        $this->dispatch($command);
        $elapsedNanoseconds = hrtime(true) - $start;

        return Duration::fromNanoseconds($elapsedNanoseconds);
    }
}
