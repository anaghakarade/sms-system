<?php

declare(strict_types=1);

namespace App\Rbac;

/**
 * Permission Domain Entity.
 */
class Permission
{
    public function __construct(
        public readonly int    $id,
        public readonly string $name,
        public readonly string $label
    ) {}
}
