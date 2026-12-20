<?php

declare(strict_types=1);

namespace App\Contracts\Sms;

/**
 * SMS Provider abstraction.
 *
 * WHY: Removes the 2Factor.in URL from every service that needs to send SMS.
 * Any provider (Fast2SMS, Textlocal, Mock) implements this interface.
 * SmsService depends ONLY on this contract — never on a concrete provider.
 *
 * To add a new provider:
 *   1. Create src/Infrastructure/Sms/NewProvider.php implementing SmsProviderInterface.
 *   2. Register it in src/Infrastructure/Sms/SmsProviderManager.php.
 *   3. Set 'sms' => 'new_provider' in config/services.php.
 *   Zero changes to SmsService.
 */
interface SmsProviderInterface
{
    /**
     * Send an SMS message to a single phone number.
     *
     * @param  string     $phone    10-digit phone number (without country code).
     * @param  string     $message  Plain-text message body.
     * @return SmsResult            Immutable result value object.
     */
    public function send(string $phone, string $message): SmsResult;

    /**
     * Return the unique slug for this provider, e.g. '2factor', 'fast2sms'.
     */
    public function getName(): string;

    /**
     * Quick availability probe — returns false if API keys are missing or provider is down.
     */
    public function isAvailable(): bool;
}
