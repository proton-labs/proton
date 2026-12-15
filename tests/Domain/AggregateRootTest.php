<?php

declare(strict_types=1);

namespace Proton\Tests\Domain;

use PHPUnit\Framework\TestCase;
use Proton\Domain\AggregateRoot;
use Proton\Event\DomainEvent;

final class AggregateRootTest extends TestCase
{
    public function testRecordsAndPullsDomainEvents(): void
    {
        $event1 = new readonly class('agg-1') extends DomainEvent {};
        $event2 = new readonly class('agg-1') extends DomainEvent {};

        $aggregate = new class('agg-1') extends AggregateRoot {
            public function __construct(private readonly string $id) {}

            public function aggregateId(): string
            {
                return $this->id;
            }

            public function trigger(DomainEvent $event): void
            {
                $this->record($event);
            }
        };

        $aggregate->trigger($event1);
        $aggregate->trigger($event2);

        $pulled = $aggregate->pullEvents();

        $this->assertSame([$event1, $event2], $pulled);
        $this->assertSame([], $aggregate->pullEvents(), 'Queue should be empty after pulling events');
    }
}
