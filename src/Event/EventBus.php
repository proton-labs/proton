<?php

declare(strict_types=1);

namespace Proton\Event;

interface EventBus
{
    public function publish(DomainEvent ...$events): void;
}
