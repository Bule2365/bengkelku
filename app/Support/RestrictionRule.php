<?php

declare(strict_types=1);

namespace App\Support;

interface RestrictionRule
{
    public function __invoke(array $context): bool;
}
