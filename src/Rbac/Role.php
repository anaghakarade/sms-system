<?php

declare(strict_types=1);

namespace App\Rbac;

/**
 * Role Domain Entity.
 */
class Role
{
    /**
     * @param Permission[] $permissions
     */
    public function __construct(
        public readonly int    $id,
        public readonly string $name,
        public readonly string $label,
        public readonly array  $permissions = []
    ) {}
}
