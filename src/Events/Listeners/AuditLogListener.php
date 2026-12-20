<?php

declare(strict_types=1);

namespace App\Events\Listeners;

use App\Events\ListenerInterface;
use App\Events\EventInterface;
use App\Events\Events\UserRegistered;
use App\Events\Events\WalletRecharged;
use App\Events\Events\SmsQueued;
use App\Events\Events\SmsSent;
use App\Events\Events\SmsFailed;
use mysqli;

/**
 * AuditLogListener.
 *
 * WHY: Processes domain events and stores them in the immutable audit_logs database table.
 * Isolates log-persistence from direct service calls.
 */
class AuditLogListener implements ListenerInterface
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function handle(EventInterface $event): void
    {
        $userId = null;
        $action = $event->getName();
        $targetType = null;
        $targetId = null;
        $newValue = null;

        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

        if ($event instanceof UserRegistered) {
            $userId = $event->userId;
            $targetType = 'users';
            $targetId = $event->userId;
            $newValue = json_encode(['email' => $event->email]);
        } elseif ($event instanceof WalletRecharged) {
            $userId = $event->userId;
            $targetType = 'transactions';
            $newValue = json_encode([
                'amount' => $event->amount->getAmount(),
                'reference_id' => $event->referenceId
            ]);
        } elseif ($event instanceof SmsQueued) {
            $userId = $event->userId;
            $targetType = 'sms_queue';
            $targetId = $event->jobId;
            $newValue = json_encode([
                'recipient' => $event->recipient->getValue()
            ]);
        } elseif ($event instanceof SmsSent) {
            $userId = $event->userId;
            $targetType = 'sms_logs';
            $newValue = json_encode([
                'recipient' => $event->recipient->getValue(),
                'provider_msg_id' => $event->providerMessageId,
                'cost' => $event->cost
            ]);
        } elseif ($event instanceof SmsFailed) {
            $userId = $event->userId;
            $newValue = json_encode([
                'recipient' => $event->recipient->getValue(),
                'error' => $event->errorMessage
            ]);
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO audit_logs (user_id, action, target_type, target_id, new_value, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('ississs', $userId, $action, $targetType, $targetId, $newValue, $ip, $ua);
        $stmt->execute();
    }
}
