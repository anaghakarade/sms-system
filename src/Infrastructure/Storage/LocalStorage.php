<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use App\Contracts\Storage\FileStorageInterface;

/**
 * Local File System Storage.
 *
 * Stores uploads locally under the public directory.
 */
class LocalStorage implements FileStorageInterface
{
    private string $baseDir;
    private string $baseUrl;

    public function __construct(string $baseDir, string $baseUrl)
    {
        $this->baseDir = rtrim($baseDir, '/\\');
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function put(string $path, string $contents): bool
    {
        $fullPath = $this->baseDir . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
        $dir = dirname($fullPath);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return file_put_contents($fullPath, $contents) !== false;
    }

    public function get(string $path): ?string
    {
        $fullPath = $this->baseDir . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
        if (!file_exists($fullPath)) {
            return null;
        }

        $res = file_get_contents($fullPath);
        return $res !== false ? $res : null;
    }

    public function delete(string $path): bool
    {
        $fullPath = $this->baseDir . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        return true;
    }

    public function url(string $path): string
    {
        return $this->baseUrl . '/' . ltrim(str_replace('\\', '/', $path), '/');
    }

    public function exists(string $path): bool
    {
        $fullPath = $this->baseDir . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
        return file_exists($fullPath);
    }
}
