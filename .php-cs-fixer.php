<?php

declare(strict_types=1);

$finderClass = 'PhpCsFixer\\Finder';
$configClass = 'PhpCsFixer\\Config';

if (!class_exists($finderClass) || !class_exists($configClass)) {
    // If running in an IDE context without PHP-CS-Fixer installed, return a dummy config.
    return new class {
        public function setRules(array $rules) { return $this; }
        public function setFinder($finder) { return $this; }
    };
}

$finder = $finderClass::create()
    ->in(__DIR__ . '/src')
    ->in(__DIR__ . '/config')
    ->in(__DIR__ . '/api');

return (new $configClass())
    ->setRules([
        '@PSR12' => true,
        'strict_param' => true,
        'array_syntax' => ['syntax' => 'short'],
        'no_unused_imports' => true,
        'blank_line_after_opening_tag' => true,
        'declare_strict_types' => true,
        'single_quote' => true,
        'trailing_comma_in_multiline' => true,
    ])
    ->setFinder($finder);

