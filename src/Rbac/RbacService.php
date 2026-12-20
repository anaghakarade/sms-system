<?php

declare(strict_types=1);

namespace App\Rbac;

use mysqli;

/**
 * Role-Based Access Control (RBAC) Service.
 *
 * WHY: Decouples permission checks from hardcoded role string checks.
 * Resolves permissions dynamically from roles and permissions junction tables in DB.
 *
 * SOLID: Single Responsibility Principle.
 */
class RbacService
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Check if a user has permission to execute an action.
     */
    public function userCan(int $userId, string $permissionName): bool
    {
        // 1. Fetch user's role (fallback compatibility: if users table has role column as admin, default role_id to 1)
        $stmt = $this->conn->prepare("SELECT role_id, role FROM users WHERE id = ?");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $userRes = $stmt->get_result()->fetch_assoc();
        if (!$userRes) {
            return false;
        }

        $roleId = $userRes['role_id'];
        $roleName = $userRes['role'];

        // Backward compatibility: map string role ENUM to DB role IDs
        if ($roleId === null) {
            $stmtRole = $this->conn->prepare("SELECT id FROM roles WHERE name = ?");
            $stmtRole->bind_param('s', $roleName);
            $stmtRole->execute();
            $roleRes = $stmtRole->get_result()->fetch_assoc();
            $roleId = $roleRes ? (int)$roleRes['id'] : null;

            if ($roleId === null) {
                return false;
            }
        }

        // System Admin role overrides all permission checks (Super Admin bypass)
        if ($roleName === 'admin' || $roleId === 1) {
            return true;
        }

        // 2. Query role permissions junction table
        $stmtCheck = $this->conn->prepare(
            "SELECT COUNT(*) as allowed 
             FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = ? AND p.name = ?"
        );
        $stmtCheck->bind_param('is', $roleId, $permissionName);
        $stmtCheck->execute();
        $res = $stmtCheck->get_result()->fetch_assoc();

        return (int)($res['allowed'] ?? 0) > 0;
    }

    /**
     * Assign a role to a user.
     */
    public function assignRole(int $userId, string $roleName): bool
    {
        $stmtRole = $this->conn->prepare("SELECT id FROM roles WHERE name = ?");
        $stmtRole->bind_param('s', $roleName);
        $stmtRole->execute();
        $roleRes = $stmtRole->get_result()->fetch_assoc();
        if (!$roleRes) {
            return false;
        }

        $roleId = (int)$roleRes['id'];

        $stmtUpdate = $this->conn->prepare("UPDATE users SET role_id = ?, role = ? WHERE id = ?");
        $stmtUpdate->bind_param('isi', $roleId, $roleName, $userId);
        return $stmtUpdate->execute();
    }
}
