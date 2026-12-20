<?php

declare(strict_types=1);

namespace App\Auth\Guards;

use App\Repositories\UserRepository;

/**
 * Session Auth Guard.
 *
 * Implements authentication using traditional PHP sessions.
 */
class SessionGuard implements AuthGuardInterface
{
    private UserRepository $userRepo;
    private ?array $cachedUser = null;

    public function __construct(UserRepository $userRepo)
    {
        $this->userRepo = $userRepo;
    }

    public function check(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return !empty($_SESSION['user_id']);
    }

    public function userId(): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    public function user(): ?array
    {
        $id = $this->userId();
        if ($id === null) {
            return null;
        }

        if ($this->cachedUser === null) {
            $this->cachedUser = $this->userRepo->findById($id);
        }

        return $this->cachedUser;
    }
}
