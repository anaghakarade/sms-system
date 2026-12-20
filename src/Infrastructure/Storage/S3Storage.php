<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use App\Contracts\Storage\FileStorageInterface;

/**
 * S3 Storage driver stub for enterprise cloud setups.
 */
class S3Storage implements FileStorageInterface
{
    private string $bucket;

    public function __construct(string $bucket = 'smsflow-assets')
    {
        $this->bucket = $bucket;
    }

    public function put(string $path, string $contents): bool
    {
        return false; // Stub
    }

    public function get(string $path): ?string
    {
        return null; // Stub
    }

    public function delete(string $path): bool
    {
        return true; // Stub
    }

    public function url(string $path): string
    {
        return "https://s3.amazonaws.com/{$this->bucket}/" . ltrim($path, '/');
    }

    public function exists(string $path): bool
    {
        return false; // Stub
    }
}
