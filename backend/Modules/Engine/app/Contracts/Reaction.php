<?php

namespace Modules\Engine\Contracts;

interface Reaction
{
    public function run(int $userId, array $params): array;
}
