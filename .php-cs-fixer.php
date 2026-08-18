<?php

declare(strict_types=1);

return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true,
        'array_syntax' => ['syntax' => 'short'],
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'declare_strict_types' => true,
        'single_quote' => true,
        'no_extra_blank_lines' => true,
    ])
    ->setRiskyAllowed(true)
    ->setFinder(
        PhpCsFixer\Finder::create()
            ->in([
                __DIR__ . '/edd-shared/src',
                __DIR__ . '/edd-order-service/src',
                __DIR__ . '/edd-inventory-service/src',
                __DIR__ . '/edd-payment-service/src',
                __DIR__ . '/edd-saga-orchestrator/src',
                __DIR__ . '/edd-notification-service/src',
                __DIR__ . '/edd-analytics-service/src',
            ])
    )
    ->setUsingCache(true);
