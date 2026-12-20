<?php

declare(strict_types=1);

/**
 * Service Driver Bindings.
 *
 * Swap driver values here to test new implementation layers instantly.
 */
return [
    'queue'         => 'database',     // options: 'database', 'null'
    'sms_provider'  => '2factor',      // options: '2factor', 'mock'
    'payment'       => 'razorpay',     // options: 'razorpay', 'mock'
    'storage'       => 'local',        // options: 'local', 's3'
    'cache'         => 'null',         // options: 'null', 'array'
];
