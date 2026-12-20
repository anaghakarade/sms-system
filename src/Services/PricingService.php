<?php
/**
 * PricingService
 *
 * Handles business logic for pricing slab management (CRUD + validation).
 */

namespace App\Services;

use App\Repositories\PricingRepository;
use App\Repositories\SystemLogRepository;

class PricingService
{
    private PricingRepository $pricing;
    private SystemLogRepository $systemLog;

    public function __construct(PricingRepository $pricing, SystemLogRepository $systemLog)
    {
        $this->pricing   = $pricing;
        $this->systemLog = $systemLog;
    }

    /** Return all pricing slabs. */
    public function all(): array
    {
        return $this->pricing->all();
    }

    /**
     * Resolve the per-SMS cost for a given wallet balance.
     * Falls back to ₹1.00 if no slab matches.
     */
    public function resolveCost(float $balance): float
    {
        $slab = $this->pricing->findSlabForBalance($balance);
        return $slab ? (float)$slab['sms_cost'] : 1.00;
    }

    /**
     * Add a new pricing slab after validation.
     * Returns ['success' => bool, 'message' => string]
     */
    public function addSlab(
        float $min,
        float $max,
        float $cost,
        int $validity,
        int $adminId
    ): array {
        if ($min < 0 || $max <= $min) {
            return ['success' => false, 'message' => 'Max amount must be greater than min amount.'];
        }
        if ($cost <= 0) {
            return ['success' => false, 'message' => 'SMS cost must be greater than zero.'];
        }
        if ($validity <= 0) {
            return ['success' => false, 'message' => 'Validity must be at least 1 day.'];
        }

        $id = $this->pricing->create($min, $max, $cost, $validity);
        if (!$id) {
            return ['success' => false, 'message' => 'Failed to add slab.'];
        }

        $this->systemLog->log(
            'pricing_add',
            "Admin #{$adminId} added pricing slab #{$id}: ₹{$min}–₹{$max} @ ₹{$cost}/SMS"
        );

        return ['success' => true, 'message' => 'Slab added successfully!'];
    }

    /**
     * Edit an existing pricing slab.
     * Returns ['success' => bool, 'message' => string]
     */
    public function editSlab(
        int $slabId,
        float $min,
        float $max,
        float $cost,
        int $validity,
        int $adminId
    ): array {
        if ($min < 0 || $max <= $min) {
            return ['success' => false, 'message' => 'Max amount must be greater than min amount.'];
        }

        $ok = $this->pricing->update($slabId, $min, $max, $cost, $validity);
        if (!$ok) {
            return ['success' => false, 'message' => 'Failed to update slab.'];
        }

        $this->systemLog->log(
            'pricing_edit',
            "Admin #{$adminId} updated pricing slab #{$slabId}."
        );

        return ['success' => true, 'message' => 'Slab updated successfully!'];
    }

    /**
     * Delete a pricing slab.
     * Returns ['success' => bool, 'message' => string]
     */
    public function deleteSlab(int $slabId, int $adminId): array
    {
        $ok = $this->pricing->delete($slabId);
        if (!$ok) {
            return ['success' => false, 'message' => 'Failed to delete slab.'];
        }

        $this->systemLog->log(
            'pricing_delete',
            "Admin #{$adminId} deleted pricing slab #{$slabId}."
        );

        return ['success' => true, 'message' => 'Slab deleted successfully!'];
    }
}
