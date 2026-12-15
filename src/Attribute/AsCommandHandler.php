<?php

declare(strict_types=1);

namespace Proton\Attribute;

use Attribute;
use Proton\Command\Command;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class AsCommandHandler
{
    /**
     * @param class-string<Command>|null $command
     */
    public function __construct(
        public ?string $command = null,
        public string $method = '__invoke',
    ) {}
}
