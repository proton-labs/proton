<?php

declare(strict_types=1);

namespace Proton\Tests\Bus;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Proton\Attribute\AsCommandHandler;
use Proton\Attribute\AsEventListener;
use Proton\Attribute\AsQueryHandler;
use Proton\Bus\AttributeBusRegistrar;
use Proton\Bus\InMemoryCommandBus;
use Proton\Bus\InMemoryEventBus;
use Proton\Bus\InMemoryQueryBus;
use Proton\Command\Command;
use Proton\Event\DomainEvent;
use Proton\Query\Query;

final class AttributeBusRegistrarTest extends TestCase
{
    public function testRegistersInvokableClassHandlersAutomatically(): void
    {
        $commandBus = new InMemoryCommandBus();
        $queryBus = new InMemoryQueryBus();
        $eventBus = new InMemoryEventBus();

        $cmdHandler = new #[AsCommandHandler] class {
            public bool $executed = false;

            public function __invoke(SampleCommand $command): void
            {
                $this->executed = true;
            }
        };

        $queryHandler = new #[AsQueryHandler] class {
            public function __invoke(SampleQuery $query): string
            {
                return 'hello-' . $query->name;
            }
        };

        $eventListener = new #[AsEventListener] class {
            /** @var list<string> */
            public array $received = [];

            public function __invoke(SampleEvent $event): void
            {
                $this->received[] = $event->aggregateId;
            }
        };

        $registrar = new AttributeBusRegistrar($commandBus, $queryBus, $eventBus);
        $registrar->register($cmdHandler, $queryHandler, $eventListener);

        $commandBus->dispatch(new SampleCommand());
        $this->assertTrue($cmdHandler->executed);

        $this->assertSame('hello-proton', $queryBus->ask(new SampleQuery('proton')));

        $eventBus->publish(new SampleEvent('order-42'));
        $this->assertSame(['order-42'], $eventListener->received);
    }

    public function testRegistersMultiMethodProjectorWithMethodAttributes(): void
    {
        $eventBus = new InMemoryEventBus();

        $projector = new class {
            /** @var list<string> */
            public array $log = [];

            #[AsEventListener]
            public function onSampleEvent(SampleEvent $event): void
            {
                $this->log[] = 'sample:' . $event->aggregateId;
            }

            #[AsEventListener]
            public function onSecondEvent(SecondSampleEvent $event): void
            {
                $this->log[] = 'second:' . $event->aggregateId;
            }
        };

        $registrar = new AttributeBusRegistrar(eventBus: $eventBus);
        $registrar->register($projector);

        $eventBus->publish(
            new SampleEvent('1'),
            new SecondSampleEvent('2'),
        );

        $this->assertSame(['sample:1', 'second:2'], $projector->log);
    }

    public function testThrowsWhenParameterTypeCannotBeInferred(): void
    {
        $invalidHandler = new #[AsCommandHandler] class {
            public function __invoke(string $notACommand): void {}
        };

        $registrar = new AttributeBusRegistrar(new InMemoryCommandBus());

        $this->expectException(InvalidArgumentException::class);
        $registrar->register($invalidHandler);
    }
}

final readonly class SampleCommand implements Command {}

final readonly class SampleQuery implements Query
{
    public function __construct(public string $name) {}
}

final readonly class SampleEvent extends DomainEvent {}

final readonly class SecondSampleEvent extends DomainEvent {}
