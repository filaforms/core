<?php

declare(strict_types=1);

use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;

return [
    /*
    |--------------------------------------------------------------------------
    | Features Configuration
    |--------------------------------------------------------------------------
    |
    | Configure package features using the type-safe enum-based configurator.
    | This provides clean control over core functionality.
    |
    */
    'features' => FeatureConfigurator::configure()
        ->enable(
            FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN,
            FilaFormsFeature::NOTIFICATIONS_EMAIL_AUTO_RESPONSE,
            FilaFormsFeature::NOTIFICATIONS_IN_APP,
            FilaFormsFeature::FIELD_UI_WIDTH_CONTROL,
            FilaFormsFeature::ANALYTICS,
            FilaFormsFeature::SUBMISSION_SEQUENTIAL_NUMBER,
        )
        ->disable(
            FilaFormsFeature::MULTI_TENANCY,
        ),

    /*
    |--------------------------------------------------------------------------
    | Database Configuration
    |--------------------------------------------------------------------------
    |
    | Configure database table names and column names.
    |
    */
    'database' => [
        'table_names' => [
            'forms' => 'forms',
            'form_submissions' => 'form_submissions',
            'form_events' => 'form_events',
        ],
        'column_names' => [
            'tenant_foreign_key' => 'tenant_id',
        ],

        /*
        | Only read when multi-tenancy is enabled, and only to derive the tenant
        | foreign key type at migration time. Leave null for an auto-incrementing
        | integer key; name the model when tenants are keyed by UUID or ULID.
        */
        'tenant_model' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Public Routes Configuration
    |--------------------------------------------------------------------------
    |
    | Configure how public form routes are registered and handled.
    | Forms are accessed via ULID which are globally unique across all tenants.
    |
    */
    'routes' => [
        'enabled' => true,
        'prefix' => 'filaforms',
        'middleware' => ['web'],
        'domain' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    |
    | Configure security features for form submissions.
    |
    */
    'security' => [
        'honeypot' => [
            'enabled' => true,
            'field_name' => 'website',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage Configuration
    |--------------------------------------------------------------------------
    |
    | Configure file storage for form submissions.
    |
    */
    'storage' => [
        'disk' => env('FILA_FORMS_STORAGE_DISK', 'local'),
        'path' => 'form-submissions',
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications Configuration
    |--------------------------------------------------------------------------
    |
    | Configure notification settings for form submissions.
    |
    */
    'notifications' => [
        'admin_emails' => [
            //             'john.doe@gmail.com'
        ],
        'from_email' => env('FILA_FORMS_FROM_EMAIL', env('MAIL_FROM_ADDRESS')),
        'from_name' => env('FILA_FORMS_FROM_NAME', env('MAIL_FROM_NAME')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Field Types Availability
    |--------------------------------------------------------------------------
    |
    | Configure which field types are available in forms.
    | These restrictions are independent of Custom Fields plugin restrictions.
    | Use 'enabled' to allow only specific types, or 'disabled' to exclude types.
    |
    */
    /*
    |--------------------------------------------------------------------------
    | Forms Configuration
    |--------------------------------------------------------------------------
    |
    | Configure form rendering behavior.
    | section_type: 'section', 'fieldset', or 'headless'
    |
    */
    'forms' => [
        'section_type' => 'section',
    ],

    /*
    |--------------------------------------------------------------------------
    | Display Formats
    |--------------------------------------------------------------------------
    |
    | Default display formats for date/time fields and phone input.
    | These can be overridden at runtime via FilaFormsPlugin methods
    | (e.g. dateFormatUsing()) for per-tenant apps.
    |
    */
    'formats' => [
        'date' => 'Y-m-d',
        'datetime' => 'Y-m-d H:i:s',
        'time' => 'H:i',
        'phone' => [
            'pattern' => '/^\d{10}$/',
            'mask' => '(999) 999-9999',
            'placeholder' => '(XXX) XXX-XXXX',
        ],
    ],

    'field_types' => [
        'enabled' => [
            // Empty array = all field types enabled (default)
            // Specify field type keys to allow only those types:
            // 'text', 'textarea', 'select', 'checkbox', 'number'
        ],
        'disabled' => [
            // Specify field type keys to disable in forms:
            // 'rich_editor', 'markdown_editor'
        ],
    ],
];
