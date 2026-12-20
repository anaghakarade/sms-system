<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF token if none exists
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$conn = new mysqli("localhost", "root", "", "sms_system");
if ($conn->connect_error) {
  die("DB Connection Failed: " . $conn->connect_error);
}

// CSRF Helpers
if (!function_exists('validate_csrf')) {
    function validate_csrf(?string $token): bool {
        return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token ?? '');
    }
}

if (!function_exists('regenerate_csrf')) {
    function regenerate_csrf(): void {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
}

// PSR-4 Autoloader for App\ namespace → src/
spl_autoload_register(function (string $class): void {
    $prefix   = 'App\\';
    $base_dir = __DIR__ . '/../src/';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return; // Not in our namespace — skip
    }

    $relative = substr($class, strlen($prefix));
    $file     = $base_dir . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});// Auto-migrate tables if audit_logs is missing (Dev/Local environment convenience)
if ($conn->query("SHOW TABLES LIKE 'audit_logs'")?->num_rows === 0) {
    $migrationFiles = [
        __DIR__ . '/../migrations/001_initial_schema.sql',
        __DIR__ . '/../migrations/002_rbac_tables.sql',
        __DIR__ . '/../migrations/003_audit_logs.sql',
        __DIR__ . '/../migrations/004_api_keys.sql',
    ];
    foreach ($migrationFiles as $file) {
        if (file_exists($file)) {
            $sql = file_get_contents($file);
            // Run multi-query
            $conn->multi_query($sql);
            do {
                // flush multi query buffers
                if ($res = $conn->store_result()) {
                    $res->free();
                }
            } while ($conn->more_results() && $conn->next_result());
        }
    }
}
