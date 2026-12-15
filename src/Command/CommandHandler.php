<?php

declare(strict_types=1);

namespace Proton\Command;

interface CommandHandler
{
    public function handle(Command $command): void;
}
