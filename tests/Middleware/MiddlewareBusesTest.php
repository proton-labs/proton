<?php

declare(strict_types=1);

namespace Proton\Tests\Middleware;

use PHPUnit\Framework\TestCase;
use Proton\Bus\InMemoryCommandBus;
use Proton\Bus\InMemoryQueryBus;
use Proton\Command\Command;
use Proton\Middleware\CommandMiddleware;
use Proton\Middleware\LoggingMiddleware;
use Proton\Middleware\MiddlewareCommandBus;
use Proton\Middleware\MiddlewareQueryBus;
use Proton\Middleware\TimingMiddleware;
use Proton\Query\Query;
use RuntimeException;
use Time\Duration;

final class MiddlewareBusesTest extends TestCase
{
    public function testExecutesCommandMiddlewaresInFifoOrder(): void
    {
        $trace = [];
        $innerBus = new InMemoryCommandBus();

        $command = new readonly class implements Command {};
        $innerBus->register($command::class, static function (Command $c) use (&$trace): void {
            $trace[] = 'handler';
        });

        $first = new class($trace) implements CommandMiddleware {
            /** @param list<string> $trace */
            public function __construct(private array &$trace) {}

            public function handle(Command $command, callable $next): void
            {
                $this->trace[] = 'first:before';
                $next($command);
                $this->trace[] = 'first:after';
            }
        };

        $second = new class($trace) implements CommandMiddleware {
            /** @param list<string> $trace */
            public function __construct(private array &$trace) {}

            public function handle(Command $command, callable $next): void
            {
                $this->trace[] = 'second:before';
                $next($command);
                $this->trace[] = 'second:after';
            }
        };

        $bus = new MiddlewareCommandBus($innerBus, $first, $second);
        $bus->dispatch($command);

        $this->assertSame([
            'first:before',
            'second:before',
            'handler',
            'second:after',
            'first:after',
        ], $trace);
    }

    public function testTimingAndLoggingMiddlewareWorkForQueriesAndCommands(): void
    {
        $logs = [];
        $measured = [];

        $logging = new LoggingMiddleware(static function (string $message, array $context) use (&$logs): void {
            $logs[] = $message;
        });

        $timing = new TimingMiddleware(static function (Command|Query $message, Duration $duration) use (&$measured): void {
            $measured[] = [$message::class, $duration];
        });

        $innerQueryBus = new InMemoryQueryBus();
        $query = new readonly class(10) implements Query {
            public function __construct(public int $value) {}
        };
        $innerQueryBus->register($query::class, static fn (Query $q): int => $q->value + 5);

        $queryBus = new MiddlewareQueryBus($innerQueryBus, $logging, $timing);
        $result = $queryBus->ask($query);

        $this->assertSame(15, $result);
        $this->assertCount(2, $logs);
        $this->assertStringContainsString('Dispatching query', $logs[0]);
        $this->assertStringContainsString('Handled query', $logs[1]);
        $this->assertCount(1, $measured);
        $this->assertSame($query::class, $measured[0][0]);
        $this->assertFalse($measured[0][1]->negative);
    }

    public function testLoggingMiddlewareRecordsFailureAndRethrowsException(): void
    {
        $logs = [];
        $logging = new LoggingMiddleware(static function (string $message) use (&$logs): void {
            $logs[] = $message;
        });

        $innerCommandBus = new InMemoryCommandBus();
        $command = new readonly class implements Command {};
        $innerCommandBus->register($command::class, static function (): void {
            throw new RuntimeException('Boom');
        });

        $bus = new MiddlewareCommandBus($innerCommandBus, $logging);

        try {
            $bus->dispatch($command);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Boom', $e->getMessage());
        }

        $this->assertCount(2, $logs);
        $this->assertStringContainsString('Failed command', $logs[1]);
        $this->assertStringContainsString('Boom', $logs[1]);
    }
}
