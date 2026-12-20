<?php

declare(strict_types=1);

namespace App\Auth\Guards;

use App\Repositories\UserRepository;
use App\Domain\Common\ValueObjects\ApiKey;
use mysqli;

/**
 * ApiKey Auth Guard.
 *
 * Implements API key token authentication for programmatic consumers.
 * Parses standard header format: Authorization: Bearer [TOKEN]
 */
class ApiKeyGuard implements AuthGuardInterface
{
    private mysqli $conn;
    private UserRepository $userRepo;
    private ?array $cachedUser = null;
    private ?int $resolvedUserId = null;

    public function __construct(mysqli $conn, UserRepository $userRepo)
    {
        $this->conn = $conn;
        $this->userRepo = $userRepo;
    }

    public function check(): bool
    {
        return $this->resolveUserId() !== null;
    }

    public function userId(): ?int
    {
        return $this->resolveUserId();
    }

    public function user(): ?array
    {
        $userId = $this->resolveUserId();
        if ($userId === null) {
            return null;
        }

        if ($this->cachedUser === null) {
            $this->cachedUser = $this->userRepo->findById($userId);
        }

        return $this->cachedUser;
    }

    /**
     * Resolve user ID from request API Key.
     */
    private function resolveUserId(): ?int
    {
        if ($this->resolvedUserId !== null) {
            return $this->resolvedUserId;
        }

        // 1. Extract API Key token from Authorization header or request parameter
        $token = $this->extractToken();
        if (empty($token)) {
            return null;
        }

        try {
            $apiKeyVo = new ApiKey($token);
            $hash = $apiKeyVo->getHash();

            // 2. Lookup hash in DB
            $stmt = $this->conn->prepare(
                "SELECT user_id FROM api_keys 
                 WHERE key_hash = ? AND (expires_at IS NULL OR expires_at > NOW()) 
                 LIMIT 1"
            );
            $stmt->bind_param('s', $hash);
            $stmt->execute();
            $res = $stmt->get_result()->fetch_assoc();

            if ($res) {
                $this->resolvedUserId = (int)$res['user_id'];
                
                // Track last used timestamp
                $stmtUpdate = $this->conn->prepare("UPDATE api_keys SET last_used = NOW() WHERE key_hash = ?");
                $stmtUpdate->bind_param('s', $hash);
                $stmtUpdate->execute();

                return $this->resolvedUserId;
            }
        } catch (\Throwable $e) {
            // Silence parsing exceptions, request remains unauthenticated
        }

        return null;
    }

    /**
     * Parse token from Bearer prefix or request parameters.
     */
    private function extractToken(): ?string
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (str_starts_with(strtolower($authHeader), 'bearer ')) {
            return substr($authHeader, 7);
        }

        return $_GET['api_key'] ?? $_POST['api_key'] ?? null;
    }
}
