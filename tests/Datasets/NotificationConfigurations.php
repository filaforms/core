<?php

declare(strict_types=1);

/**
 * Shared datasets for notification system testing
 * These contain simple data structures that get transformed during test execution
 */

// Feature flag combinations: [admin_email, auto_response, app]
dataset('feature_combinations', [
    'all_disabled' => [false, false, false],
    'admin_email_only' => [true, false, false],
    'auto_response_only' => [false, true, false],
    'app_only' => [false, false, true],
    'admin_and_auto_response' => [true, true, false],
    'admin_and_app' => [true, false, true],
    'auto_response_and_app' => [false, true, true],
    'all_enabled' => [true, true, true],
]);

// Notification configuration data for validation testing
dataset('notification_validation_configs', [
    'missing_email_field' => [
        [
            'enabled' => true,
            'sendAutoResponse' => true,
            'autoResponseEmailField' => null,
            'autoResponseMessage' => 'Thank you for your submission.',
        ],
        false,
    ],
    'empty_message' => [
        [
            'enabled' => true,
            'sendAutoResponse' => true,
            'autoResponseEmailField' => 'email',
            'autoResponseMessage' => '',
        ],
        false,
    ],
    'valid_config' => [
        [
            'enabled' => true,
            'sendAutoResponse' => true,
            'autoResponseEmailField' => 'email',
            'autoResponseMessage' => 'Thank you for your submission.',
        ],
        true,
    ],
]);

// User count scenarios for app notifications
dataset('user_count_scenarios', [
    'empty_users' => 0,
    'single_user' => 1,
    'multiple_users' => 3,
]);
