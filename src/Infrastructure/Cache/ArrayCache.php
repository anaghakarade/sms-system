<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use App\Contracts\Cache\CacheInterface;

/**
 * Array Cache (In-Memory Dev Cache).
 *
 * Useful for development and test scenarios where state remains inside
 * a single thread/request execution.
 */
class ArrayCache implements CacheInterface
{
    private array $data = [];
    private array $expiry = [];

    public function get(string $key, mixed $default = null): mixed
    {
        if (!isset($this->data[$key])) {
            return $default;
        }

        if (isset($this->expiry[$key]) && $this->expiry[$key] < time()) {
            $this->forget($key);
            return $default;
        }

        return $this->data[$key];
    }

    public function set(string $key, mixed $value, int $ttl = 300): void
    {
        $this->data[$key] = $value;
        $this->expiry[$key] = time() + $ttl;
    }

    public function forget(string $key): void
    {
        unset($this->data[$key], $this->expiry[$key]);
    }

    public function flush(): void
    {
        $this->data = [];
        $this->expiry = [];
    }
}
