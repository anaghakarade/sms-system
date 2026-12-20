<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use App\Contracts\Cache\CacheInterface;

/**
 * Null Cache driver (no-op bypass).
 *
 * Standard fallback when caching is disabled in config.
 */
class NullCache implements CacheInterface
{
    public function get(string $key, mixed $default = null): mixed
    {
        return $default;
    }

    public function set(string $key, mixed $value, int $ttl = 300): void
    {
        // No-op
    }

    public function forget(string $key): void
    {
        // No-op
    }

    public function flush(): void
    {
        // No-op
    }
}
