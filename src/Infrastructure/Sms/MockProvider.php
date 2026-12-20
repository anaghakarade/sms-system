<?php

declare(strict_types=1);

namespace App\Infrastructure\Sms;

use App\Contracts\Sms\SmsProviderInterface;
use App\Contracts\Sms\SmsResult;
use App\Contracts\Logging\LoggerInterface;

/**
 * Mock Provider for development / local sandbox environments.
 *
 * WHY: Enables developers to test end-to-end SMS flows without using
 * paid credits or calling real SMS API gateways.
 */
class MockProvider implements SmsProviderInterface
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function send(string $phone, string $message): SmsResult
    {
        $msgId = 'mock_msg_' . bin2hex(random_bytes(8));
        
        $this->logger->info("Sandbox SMS dispatch simulated: to={phone} body={body} msg_id={msg_id}", [
            'phone' => $phone,
            'body' => $message,
            'msg_id' => $msgId
        ]);

        return SmsResult::ok($this->getName(), $msgId, ['simulated' => true]);
    }

    public function getName(): string
    {
        return 'mock';
    }

    public function isAvailable(): bool
    {
        return true;
    }
}
