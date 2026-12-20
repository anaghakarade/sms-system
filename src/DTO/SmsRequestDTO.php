<?php

declare(strict_types=1);

namespace App\DTO;

use App\Domain\Common\ValueObjects\PhoneNumber;
use App\Domain\Common\ValueObjects\SmsMessage;

/**
 * DTO for incoming SMS send requests.
 *
 * WHY: Replaces generic associative arrays, making inputs explicit,
 * typed, and self-documenting.
 */
final class SmsRequestDTO
{
    /**
     * @param PhoneNumber[] $recipients
     */
    public function __construct(
        public readonly array      $recipients,
        public readonly SmsMessage $message,
    ) {}

    /**
     * Factory to build validated DTO from raw array data.
     *
     * @param array{phone: string, message: string} $data
     */
    public static function fromArray(array $data): self
    {
        $phoneRaw = $data['phone'] ?? '';
        $messageRaw = $data['message'] ?? '';

        $phones = array_map('trim', explode(',', $phoneRaw));
        $recipients = [];
        foreach ($phones as $phone) {
            if (!empty($phone)) {
                $recipients[] = new PhoneNumber($phone);
            }
        }

        return new self($recipients, new SmsMessage($messageRaw));
    }
}
