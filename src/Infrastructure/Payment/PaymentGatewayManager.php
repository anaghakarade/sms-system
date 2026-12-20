<?php

declare(strict_types=1);

namespace App\Infrastructure\Payment;

use App\Contracts\Payment\PaymentGatewayInterface;
use InvalidArgumentException;

/**
 * Payment Gateway Driver Manager.
 */
class PaymentGatewayManager
{
    private string $defaultDriver;
    private array $config;
    /**
     * @var array<string, PaymentGatewayInterface>
     */
    private array $resolved = [];

    public function __construct(string $defaultDriver, array $config)
    {
        $this->defaultDriver = $defaultDriver;
        $this->config = $config;
    }

    /**
     * Resolve gateway driver.
     */
    public function driver(?string $name = null): PaymentGatewayInterface
    {
        $name = $name ?? $this->defaultDriver;

        if (isset($this->resolved[$name])) {
            return $this->resolved[$name];
        }

        switch ($name) {
            case 'razorpay':
                $key = $this->config['razorpay_key'] ?? '';
                $secret = $this->config['razorpay_secret'] ?? '';
                $this->resolved[$name] = new RazorpayGateway($key, $secret);
                break;
            case 'mock':
                $this->resolved[$name] = new MockGateway();
                break;
            default:
                throw new InvalidArgumentException("Payment gateway driver [{$name}] is not supported.");
        }

        return $this->resolved[$name];
    }
}
