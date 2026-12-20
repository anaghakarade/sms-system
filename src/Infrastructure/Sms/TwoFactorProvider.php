<?php

declare(strict_types=1);

namespace App\Infrastructure\Sms;

use App\Contracts\Sms\SmsProviderInterface;
use App\Contracts\Sms\SmsResult;

/**
 * 2Factor SMS API Provider.
 *
 * Wraps outgoing HTTP requests to the 2factor.in portal API.
 */
class TwoFactorProvider implements SmsProviderInterface
{
    private string $apiKey;

    public function __construct(string $apiKey)
    {
        $this->apiKey = $apiKey;
    }

    public function send(string $phone, string $message): SmsResult
    {
        $url = "https://2factor.in/API/V1/{$this->apiKey}/SMS/{$phone}/" . urlencode($message);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $response = curl_exec($ch);
        $curlErr = curl_errno($ch);
        $curlErrorMsg = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            return SmsResult::fail($this->getName(), 'cURL Error: ' . $curlErrorMsg);
        }

        $data = json_decode((string)$response, true);
        if (isset($data['Status']) && $data['Status'] === 'Success') {
            return SmsResult::ok($this->getName(), (string)($data['Details'] ?? ''), $data);
        }

        return SmsResult::fail($this->getName(), (string)($data['Details'] ?? 'API response failed'), $data ?? []);
    }

    public function getName(): string
    {
        return '2factor';
    }

    public function isAvailable(): bool
    {
        return !empty($this->apiKey);
    }
}
