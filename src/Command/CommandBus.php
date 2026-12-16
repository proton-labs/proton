<?php

declare(strict_types=1);

namespace Proton\Command;

interface CommandBus
{
    public function dispatch(Command $command): void;
}
