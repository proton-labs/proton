<?php

declare(strict_types=1);

namespace Proton\Attribute;

use Attribute;
use Proton\Event\DomainEvent;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class AsEventListener
{
    /**
     * @param class-string<DomainEvent>|null $event
     */
    public function __construct(
        public ?string $event = null,
        public string $method = '__invoke',
    ) {}
}
