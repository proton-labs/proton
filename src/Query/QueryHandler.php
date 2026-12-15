<?php

declare(strict_types=1);

namespace Proton\Query;

interface QueryHandler
{
    public function ask(Query $query): mixed;
}
