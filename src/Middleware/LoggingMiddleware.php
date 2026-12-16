<?php

declare(strict_types=1);

namespace Proton\Middleware;

use Proton\Command\Command;
use Proton\Query\Query;
use Throwable;

final readonly class LoggingMiddleware implements CommandMiddleware, QueryMiddleware
{
    /**
     * @param callable(string, array<string, mixed>): void $logger
     */
    public function __construct(
        private mixed $logger,
    ) {}

    public function handle(Command|Query $message, callable $next): mixed
    {
        $type = $message instanceof Command ? 'command' : 'query';
        $class = $message::class;

        ($this->logger)(sprintf('Dispatching %s %s', $type, $class), ['type' => $type, 'class' => $class]);

        try {
            $result = $next($message);
            ($this->logger)(sprintf('Handled %s %s', $type, $class), ['type' => $type, 'class' => $class]);

            return $result;
        } catch (Throwable $exception) {
            ($this->logger)(sprintf('Failed %s %s: %s', $type, $class, $exception->getMessage()), [
                'type' => $type,
                'class' => $class,
                'exception' => $exception,
            ]);

            throw $exception;
        }
    }
}
