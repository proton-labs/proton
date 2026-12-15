<?php

declare(strict_types=1);

namespace Proton\Query;

interface QueryBus
{
    public function ask(Query $query): mixed;
}
