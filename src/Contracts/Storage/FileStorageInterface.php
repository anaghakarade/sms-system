<?php

declare(strict_types=1);

namespace App\Contracts\Storage;

/**
 * File Storage abstraction.
 *
 * WHY: Decouples the application from local disk storage (uploads/).
 * Allows seamless migration to Amazon S3, Cloudflare R2, Google Cloud Storage
 * by changing a service provider class.
 *
 * SOLID: Interface Segregation & Dependency Inversion.
 */
interface FileStorageInterface
{
    /**
     * Store a file's contents at the specified path.
     *
     * @param string $path The relative path where the file should be saved.
     * @param string $contents The binary string content of the file.
     * @return bool True if the write succeeded.
     */
    public function put(string $path, string $contents): bool;

    /**
     * Retrieve a file's contents by its path.
     *
     * @param string $path The file path to retrieve.
     * @return string|null The file contents, or null if file does not exist.
     */
    public function get(string $path): ?string;

    /**
     * Delete a file by its path.
     *
     * @param string $path The file path to delete.
     * @return bool True if file deleted successfully (or did not exist).
     */
    public function delete(string $path): bool;

    /**
     * Get a public URL to download or view the file.
     *
     * @param string $path The file path.
     * @return string The absolute public URL.
     */
    public function url(string $path): string;

    /**
     * Check if a file exists.
     *
     * @param string $path The file path.
     * @return bool True if file exists.
     */
    public function exists(string $path): bool;
}
