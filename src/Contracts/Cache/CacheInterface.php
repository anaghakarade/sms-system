<?php

declare(strict_types=1);

namespace App\Contracts\Cache;

/**
 * Cache driver abstraction.
 *
 * WHY: Decouples the application from a specific caching engine.
 * Allows using a NullCache (default), in-memory ArrayCache (for testing),
 * or RedisCache in production.
 *
 * SOLID: Dependency Inversion.
 */
interface CacheInterface
{
    /**
     * Get an item from the cache.
     *
     * @param string $key The cache key.
     * @param mixed $default The default value if the key does not exist.
     * @return mixed The cached value or the default.
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Set an item in the cache.
     *
     * @param string $key The cache key.
     * @param mixed $value The value to store.
     * @param int $ttl Time to live in seconds (default 300 = 5 mins).
     */
    public function set(string $key, mixed $value, int $ttl = 300): void;

    /**
     * Remove an item from the cache.
     *
     * @param string $key The cache key.
     */
    public function forget(string $key): void;

    /**
     * Clear all cached items.
     */
    public function flush(): void;
}
