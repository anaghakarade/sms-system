<?php

declare(strict_types=1);

namespace App\Infrastructure\Sms;

use App\Contracts\Sms\SmsProviderInterface;
use App\Contracts\Sms\SmsResult;

/**
 * Fast2SMS API Provider (Stub).
 */
class Fast2SmsProvider implements SmsProviderInterface
{
    private string $apiKey;

    public function __construct(string $apiKey)
    {
        $this->apiKey = $apiKey;
    }

    public function send(string $phone, string $message): SmsResult
    {
        // Enterprise simulation stub.
        return SmsResult::fail($this->getName(), 'Fast2SMS driver is configured but not fully implemented.');
    }

    public function getName(): string
    {
        return 'fast2sms';
    }

    public function isAvailable(): bool
    {
        return !empty($this->apiKey);
    }
}
