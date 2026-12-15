<?php

declare(strict_types=1);

namespace Proton\Attribute;

use Attribute;
use Proton\Query\Query;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class AsQueryHandler
{
    /**
     * @param class-string<Query>|null $query
     */
    public function __construct(
        public ?string $query = null,
        public string $method = '__invoke',
    ) {}
}
