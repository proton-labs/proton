<?php

declare(strict_types=1);

namespace Proton\Tests\Bus;

use PHPUnit\Framework\TestCase;
use Proton\Bus\InMemoryCommandBus;
use Proton\Bus\InMemoryEventBus;
use Proton\Bus\InMemoryQueryBus;
use Proton\Command\Command;
use Proton\Event\DomainEvent;
use Proton\Query\Query;
use RuntimeException;

final class InMemoryBusesTest extends TestCase
{
    public function testCommandBusDispatchesRegisteredHandler(): void
    {
        $bus = new InMemoryCommandBus();
        $handled = false;

        $command = new readonly class('123') implements Command {
            public function __construct(public string $id) {}
        };

        $bus->register($command::class, static function (Command $c) use (&$handled): void {
            $handled = true;
        });

        $duration = $bus->dispatchTimed($command);

        self::assertTrue($handled);
        self::assertFalse($duration->negative);
        self::assertGreaterThanOrEqual(0, $duration->nanoseconds);
    }

    public function testCommandBusThrowsWhenHandlerMissing(): void
    {
        $bus = new InMemoryCommandBus();
        $command = new readonly class implements Command {};

        $this->expectException(RuntimeException::class);
        $bus->dispatch($command);
    }

    public function testQueryBusReturnsHandlerResult(): void
    {
        $bus = new InMemoryQueryBus();
        $query = new readonly class(42) implements Query {
            public function __construct(public int $number) {}
        };

        $bus->register($query::class, static function (Query $q): int {
            assert(property_exists($q, 'number') && is_int($q->number));

            return $q->number * 2;
        });

        self::assertSame(84, $bus->ask($query));
    }

    public function testEventBusNotifiesSubscribers(): void
    {
        $bus = new InMemoryEventBus();
        $received = [];

        $event = new readonly class('agg-1') extends DomainEvent {};

        $bus->subscribe($event::class, static function (DomainEvent $e) use (&$received): void {
            $received[] = $e->aggregateId;
        });

        $bus->publish($event);

        self::assertSame(['agg-1'], $received);
    }
}
