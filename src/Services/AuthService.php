<?php
/**
 * AuthService
 *
 * Handles authentication business logic: login, registration, password resets.
 * All session writes happen here — keeps controllers thin.
 */

namespace App\Services;

use App\Repositories\UserRepository;
use App\Repositories\SystemLogRepository;

class AuthService
{
    private UserRepository $users;
    private SystemLogRepository $systemLog;

    public function __construct(UserRepository $users, SystemLogRepository $systemLog)
    {
        $this->users     = $users;
        $this->systemLog = $systemLog;
    }

    /**
     * Attempt to log a user in with email + password.
     * Returns ['success' => bool, 'message' => string, 'user' => array|null]
     */
    public function login(string $email, string $password): array
    {
        $email = trim(strtolower($email));

        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password are required.', 'user' => null];
        }

        $user = $this->users->findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid email or password.', 'user' => null];
        }

        // Write session
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role']  = $user['role'];

        $this->systemLog->log('auth_login', "User #{$user['id']} logged in.");

        return ['success' => true, 'message' => 'Login successful.', 'user' => $user];
    }

    /**
     * Register a new user with email + password.
     * Returns ['success' => bool, 'message' => string]
     */
    public function register(string $email, string $password, string $confirmPassword): array
    {
        $email = trim(strtolower($email));

        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password are required.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email address.'];
        }

        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters.'];
        }

        if ($password !== $confirmPassword) {
            return ['success' => false, 'message' => 'Passwords do not match.'];
        }

        if ($this->users->findByEmail($email)) {
            return ['success' => false, 'message' => 'An account with this email already exists.'];
        }

        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $newId  = $this->users->create($email, $hashed);

        if (!$newId) {
            return ['success' => false, 'message' => 'Account creation failed. Please try again.'];
        }

        $this->systemLog->log('auth_register', "New user #{$newId} registered: {$email}");
        return ['success' => true, 'message' => 'Account created successfully.'];
    }

    /**
     * Destroy the current session (logout).
     */
    public function logout(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->systemLog->log('auth_logout', "User #{$_SESSION['user_id']} logged out.");
        }
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
    }

    /**
     * Check if the current session user is authenticated.
     */
    public function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    /**
     * Check if the current session user is an admin.
     */
    public function isAdmin(): bool
    {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }

    /**
     * Require authentication — redirect if not logged in.
     */
    public function requireAuth(string $redirectTo = '/public/login.php'): void
    {
        if (!$this->isAuthenticated()) {
            header("Location: $redirectTo");
            exit;
        }
    }

    /**
     * Require admin role — redirect if not admin.
     */
    public function requireAdmin(string $redirectTo = '/public/dashboard.php'): void
    {
        $this->requireAuth();
        if (!$this->isAdmin()) {
            header("Location: $redirectTo");
            exit;
        }
    }
}
