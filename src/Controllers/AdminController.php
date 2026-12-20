<?php
/**
 * AdminController
 *
 * Thin HTTP adapter for admin panel actions: user balance adjustments,
 * pricing slab CRUD, and settings updates.
 */

namespace App\Controllers;

use App\Services\WalletService;
use App\Services\PricingService;
use App\Repositories\SettingsRepository;
use App\Repositories\SystemLogRepository;

class AdminController
{
    private WalletService $wallet;
    private PricingService $pricing;
    private SettingsRepository $settings;
    private SystemLogRepository $systemLog;

    public function __construct(
        WalletService $wallet,
        PricingService $pricing,
        SettingsRepository $settings,
        SystemLogRepository $systemLog
    ) {
        $this->wallet    = $wallet;
        $this->pricing   = $pricing;
        $this->settings  = $settings;
        $this->systemLog = $systemLog;
    }

    // ─── Balance Adjustment ──────────────────────────────────────────────────

    /**
     * Handle admin balance credit/debit POST.
     * Returns ['success' => bool, 'message' => string]
     */
    public function handleBalanceAdjust(int $adminId, array $post): array
    {
        if (!validate_csrf($post['csrf'] ?? '')) {
            return ['success' => false, 'message' => 'Invalid CSRF token.'];
        }
        regenerate_csrf();

        $targetUserId = (int)($post['user_id']        ?? 0);
        $type         = trim($post['adjustment_type'] ?? '');
        $amount       = (float)($post['amount']       ?? 0);
        $note         = trim($post['note']            ?? '');

        return $this->wallet->adminAdjustBalance($adminId, $targetUserId, $type, $amount, $note);
    }

    // ─── Pricing Slabs ───────────────────────────────────────────────────────

    /**
     * Handle add-slab POST.
     * Returns ['success' => bool, 'message' => string]
     */
    public function handleAddSlab(int $adminId, array $post): array
    {
        if (!validate_csrf($post['csrf'] ?? '')) {
            return ['success' => false, 'message' => 'Invalid CSRF token.'];
        }
        regenerate_csrf();

        return $this->pricing->addSlab(
            (float)($post['min_amount']    ?? 0),
            (float)($post['max_amount']    ?? 0),
            (float)($post['sms_cost']      ?? 0),
            (int)  ($post['validity_days'] ?? 0),
            $adminId
        );
    }

    /**
     * Handle edit-slab POST.
     * Returns ['success' => bool, 'message' => string]
     */
    public function handleEditSlab(int $adminId, array $post): array
    {
        if (!validate_csrf($post['csrf'] ?? '')) {
            return ['success' => false, 'message' => 'Invalid CSRF token.'];
        }
        regenerate_csrf();

        return $this->pricing->editSlab(
            (int)  ($post['slab_id']       ?? 0),
            (float)($post['min_amount']    ?? 0),
            (float)($post['max_amount']    ?? 0),
            (float)($post['sms_cost']      ?? 0),
            (int)  ($post['validity_days'] ?? 0),
            $adminId
        );
    }

    /**
     * Handle delete-slab POST.
     * Returns ['success' => bool, 'message' => string]
     */
    public function handleDeleteSlab(int $adminId, array $post): array
    {
        if (!validate_csrf($post['csrf'] ?? '')) {
            return ['success' => false, 'message' => 'Invalid CSRF token.'];
        }
        regenerate_csrf();

        return $this->pricing->deleteSlab((int)($post['slab_id'] ?? 0), $adminId);
    }

    // ─── Settings ─────────────────────────────────────────────────────────────

    /**
     * Handle GST settings save POST.
     * Returns ['success' => bool, 'message' => string]
     */
    public function handleSaveSettings(int $adminId, array $post): array
    {
        if (!validate_csrf($post['csrf'] ?? '')) {
            return ['success' => false, 'message' => 'Invalid CSRF token.'];
        }
        regenerate_csrf();

        $gst = (float)($post['gst'] ?? 18.0);
        $ok  = $this->settings->setGst($gst);

        if ($ok) {
            $this->systemLog->log('settings_update', "Admin #{$adminId} updated GST to {$gst}%.");
            return ['success' => true, 'message' => 'Settings updated successfully!'];
        }

        return ['success' => false, 'message' => 'Failed to save settings.'];
    }
}
