<?php

declare(strict_types=1);

namespace Proton\Event;

interface EventListener
{
    public function handle(DomainEvent $event): void;
}
