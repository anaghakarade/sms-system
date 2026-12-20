<?php

declare(strict_types=1);

namespace App\Auth\Guards;

/**
 * Auth Guard Interface.
 *
 * WHY: Multi-guard authentication architecture.
 * Decouples request authentication mechanics from controllers/services.
 * SessionGuard processes web sessions, ApiKeyGuard processes client requests.
 * Future JwtGuard / OAuthGuard are easy to add.
 *
 * SOLID: Open-Closed & Liskov Substitution.
 */
interface AuthGuardInterface
{
    /**
     * Determine if the current request is authenticated.
     */
    public function check(): bool;

    /**
     * Get the authenticated user ID.
     */
    public function userId(): ?int;

    /**
     * Get the authenticated user array data.
     */
    public function user(): ?array;
}
