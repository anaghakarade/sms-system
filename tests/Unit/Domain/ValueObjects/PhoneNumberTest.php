<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObjects;

use App\Domain\Common\ValueObjects\PhoneNumber;
use InvalidArgumentException;

/**
 * PhoneNumber Value Object Unit Tests.
 *
 * Run with PHPUnit. Demonstrates value object validation and formatting behaviors.
 */
class PhoneNumberTest
{
    public function testValidPhoneNumberParsing(): void
    {
        $phone = new PhoneNumber('9876543210');
        if ($phone->getValue() !== '9876543210') {
            throw new \Exception('Value matching failed.');
        }
    }

    public function testFormattingMatchesStandard(): void
    {
        $phone = new PhoneNumber('9876543210');
        if ($phone->getFormatted() !== '+91 98765 43210') {
            throw new \Exception('India country formatting failed.');
        }
    }

    public function testThrowsExceptionForShortNumbers(): void
    {
        try {
            new PhoneNumber('12345');
            throw new \Exception('Short number failed to trigger validation error.');
        } catch (InvalidArgumentException $e) {
            // Success
        }
    }

    public function testThrowsExceptionForNonNumericCharacters(): void
    {
        try {
            new PhoneNumber('abcdefghij');
            throw new \Exception('Non-numeric character failed to trigger validation error.');
        } catch (InvalidArgumentException $e) {
            // Success
        }
    }
}
