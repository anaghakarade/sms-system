<?php
/**
 * AuthController
 *
 * Thin HTTP adapter for authentication endpoints.
 * Reads request data → delegates to AuthService → writes response.
 */

namespace App\Controllers;

use App\Services\AuthService;

class AuthController
{
    private AuthService $auth;

    public function __construct(AuthService $auth)
    {
        $this->auth = $auth;
    }

    /**
     * Handle login POST from the login page form.
     * Returns ['success' => bool, 'message' => string]
     */
    public function handleLogin(array $post): array
    {
        $email    = trim($post['email']    ?? '');
        $password = trim($post['password'] ?? '');
        return $this->auth->login($email, $password);
    }

    /**
     * Handle registration POST.
     * Returns ['success' => bool, 'message' => string]
     */
    public function handleRegister(array $post): array
    {
        $email    = trim($post['email']            ?? '');
        $password = trim($post['password']         ?? '');
        $confirm  = trim($post['confirm_password'] ?? '');
        return $this->auth->register($email, $password, $confirm);
    }

    /**
     * Handle logout GET/POST — destroys session and redirects.
     */
    public function handleLogout(string $redirectTo = '../public/login.php'): void
    {
        $this->auth->logout();
        header("Location: $redirectTo");
        exit;
    }

    /**
     * Enforce login check for a regular page — redirects if unauthenticated.
     */
    public function requireAuth(string $redirectTo = '../public/login.php'): void
    {
        $this->auth->requireAuth($redirectTo);
    }

    /**
     * Enforce admin check — redirects if not admin.
     */
    public function requireAdmin(string $redirectTo = '../public/dashboard.php'): void
    {
        $this->auth->requireAdmin($redirectTo);
    }
}
