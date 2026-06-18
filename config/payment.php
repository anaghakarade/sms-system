<?php

use Dotenv\Dotenv;

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->safeLoad();

$paymentEnv = static function (string ...$names): string {
    foreach ($names as $name) {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }
    }

    return '';
};

$key = $paymentEnv('RAZORPAY_KEY_ID', 'RAZORPAY_KEY');
$secret = $paymentEnv('RAZORPAY_KEY_SECRET', 'RAZORPAY_SECRET');

return [
    "razorpay_key"    => $key,
    "razorpay_secret" => $secret,
];
