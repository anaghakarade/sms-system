<?php

declare(strict_types=1);

namespace App\Infrastructure\Sms;

use App\Contracts\Sms\SmsProviderInterface;
use App\Contracts\Logging\LoggerInterface;
use InvalidArgumentException;

/**
 * SMS Provider Manager.
 *
 * Resolves SMS drivers dynamically based on config settings.
 */
class SmsProviderManager
{
    private string $defaultDriver;
    private array $config;
    private LoggerInterface $logger;
    /**
     * @var array<string, SmsProviderInterface>
     */
    private array $resolved = [];

    public function __construct(string $defaultDriver, array $config, LoggerInterface $logger)
    {
        $this->defaultDriver = $defaultDriver;
        $this->config = $config;
        $this->logger = $logger;
    }

    /**
     * Resolve provider instance by name.
     */
    public function driver(?string $name = null): SmsProviderInterface
    {
        $name = $name ?? $this->defaultDriver;

        if (isset($this->resolved[$name])) {
            return $this->resolved[$name];
        }

        switch ($name) {
            case '2factor':
                $apiKey = $_ENV['TWOFACTOR_API_KEY'] ?? $this->config['twofactor_api_key'] ?? '';
                $this->resolved[$name] = new TwoFactorProvider($apiKey);
                break;
            case 'fast2sms':
                $apiKey = $_ENV['FAST2SMS_API_KEY'] ?? $this->config['fast2sms_api_key'] ?? '';
                $this->resolved[$name] = new Fast2SmsProvider($apiKey);
                break;
            case 'mock':
                $this->resolved[$name] = new MockProvider($this->logger);
                break;
            default:
                throw new InvalidArgumentException("SMS driver [{$name}] is not supported.");
        }

        return $this->resolved[$name];
    }
}
