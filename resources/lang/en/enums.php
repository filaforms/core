<?php

declare(strict_types=1);

return [
    'display_mode' => [
        'simple' => [
            'label' => 'Single Page',
            'description' => 'Display all form fields on a single page',
        ],
        'wizard' => [
            'label' => 'Multi-Step',
            'description' => 'Break form into multiple steps based on sections',
        ],
    ],

    'submission_status' => [
        'pending' => [
            'label' => 'Pending',
            'description' => 'Submission is pending review',
        ],
        'approved' => [
            'label' => 'Approved',
            'description' => 'Submission has been approved',
        ],
        'rejected' => [
            'label' => 'Rejected',
            'description' => 'Submission has been rejected',
        ],
    ],

    'form_status' => [
        'draft' => [
            'label' => 'Draft',
            'description' => 'Form is being created',
        ],
        'active' => [
            'label' => 'Active',
            'description' => 'Form is accepting submissions',
        ],
        'inactive' => [
            'label' => 'Inactive',
            'description' => 'Form is not accepting submissions',
        ],
        'archived' => [
            'label' => 'Archived',
            'description' => 'Form is archived',
        ],
    ],

    'form_layout' => [
        'stacked' => 'Stacked',
        'horizontal' => 'Horizontal',
    ],

    'post_submit_action' => [
        'show_message' => [
            'label' => 'Show Success Message',
        ],
        'redirect' => [
            'label' => 'Redirect to URL',
        ],
    ],

    'notification_channel' => [
        'app' => [
            'label' => 'App Notification',
            'description' => 'Notify in Filament admin panel',
        ],
        'email' => [
            'label' => 'Email Notification',
            'description' => 'Send email notification',
        ],
    ],

    'visibility_mode' => [
        'always_visible' => 'Always visible',
        'show_when' => 'Show when conditions are met',
        'hide_when' => 'Hide when conditions are met',
    ],

    'visibility_logic' => [
        'all' => 'All conditions must be met (AND)',
        'any' => 'Any condition must be met (OR)',
    ],

    'visibility_operator' => [
        'equals' => 'Equals',
        'not_equals' => 'Does not equal',
        'contains' => 'Contains',
        'not_contains' => 'Does not contain',
        'greater_than' => 'Greater than',
        'less_than' => 'Less than',
        'is_empty' => 'Is empty',
        'is_not_empty' => 'Is not empty',
    ],

    'field_type_capability' => [
        'labels' => [
            'placeholder' => 'Placeholder Text',
            'description' => 'Description/Help Text',
            'validation' => 'Validation Rules',
            'settings' => 'Custom Settings',
            'options' => 'Field Options',
            'default_value' => 'Default Value',
        ],
        'descriptions' => [
            'placeholder' => 'Placeholder text shown in empty fields',
            'description' => 'Help text displayed below the field',
            'validation' => 'Validation rules like required, min/max length',
            'settings' => 'Field-specific configuration options',
            'options' => 'Predefined options for choice fields',
            'default_value' => 'Pre-filled value when the form is rendered',
        ],
    ],

    'form_event_type' => [
        'view' => 'Form View',
        'start' => 'Form Started',
        'submit' => 'Form Submitted',
    ],

    'validation_rule' => [
        'labels' => [
            'required' => 'Required',
            'filled' => 'Filled',
            'present' => 'Present',
            'string' => 'String',
            'alpha' => 'Alphabetic',
            'alpha_dash' => 'Alpha Dash',
            'alpha_num' => 'Alphanumeric',
            'uppercase' => 'Uppercase',
            'numeric' => 'Numeric',
            'integer' => 'Integer',
            'decimal' => 'Decimal',
            'between' => 'Between',
            'min' => 'Minimum',
            'max' => 'Maximum',
            'digits' => 'Digits',
            'digits_between' => 'Digits Between',
            'email' => 'Email',
            'url' => 'URL',
            'uuid' => 'UUID',
            'ip' => 'IP Address',
            'json' => 'JSON',
            'regex' => 'Regex',
            'not_regex' => 'Not Regex',
            'date' => 'Date',
            'date_format' => 'Date Format',
            'after' => 'After',
            'after_or_equal' => 'After or Equal',
            'before' => 'Before',
            'before_or_equal' => 'Before or Equal',
            'in' => 'In List',
            'not_in' => 'Not In List',
            'starts_with' => 'Starts With',
            'ends_with' => 'Ends With',
            'file' => 'File',
            'image' => 'Image',
            'mimes' => 'MIME Types',
            'boolean' => 'Boolean',
            'array' => 'Array',
            'confirmed' => 'Confirmed',
            'same' => 'Same As',
        ],
        'descriptions' => [
            'required' => 'The field must be present and not empty',
            'filled' => 'The field must not be empty when present',
            'present' => 'The field must be present but can be empty',
            'string' => 'The field must be a string',
            'alpha' => 'The field must contain only alphabetic characters',
            'alpha_dash' => 'The field may only contain letters, numbers, dashes and underscores',
            'alpha_num' => 'The field must contain only alphanumeric characters',
            'uppercase' => 'The field must be uppercase',
            'numeric' => 'The field must be a number',
            'integer' => 'The field must be an integer',
            'decimal' => 'The field must be a decimal number with specified precision',
            'between' => 'The field must be between the given minimum and maximum values',
            'min' => 'The field must have a minimum value or length',
            'max' => 'The field must not exceed a maximum value or length',
            'digits' => 'The field must be numeric and have the exact length',
            'digits_between' => 'The field must be numeric and have a length between the given values',
            'email' => 'The field must be a valid email address',
            'url' => 'The field must be a valid URL',
            'uuid' => 'The field must be a valid UUID',
            'ip' => 'The field must be a valid IP address',
            'json' => 'The field must be a valid JSON string',
            'regex' => 'The field must match the given regular expression',
            'not_regex' => 'The field must not match the given regular expression',
            'date' => 'The field must be a valid date',
            'date_format' => 'The field must match the given date format',
            'after' => 'The field must be a date after the given date',
            'after_or_equal' => 'The field must be a date after or equal to the given date',
            'before' => 'The field must be a date before the given date',
            'before_or_equal' => 'The field must be a date before or equal to the given date',
            'in' => 'The field must be one of the listed values',
            'not_in' => 'The field must not be one of the listed values',
            'starts_with' => 'The field must start with one of the given values',
            'ends_with' => 'The field must end with one of the given values',
            'file' => 'The field must be a file',
            'image' => 'The field must be an image file',
            'mimes' => 'The field must be a file with one of the listed MIME types',
            'boolean' => 'The field must be true or false',
            'array' => 'The field must be an array',
            'confirmed' => 'The field must have a matching confirmation field',
            'same' => 'The field must match another field',
        ],
        'prompts' => [
            'select_rule' => 'Select a validation rule',
        ],
        'parameter_help' => [
            'min' => 'Enter the minimum value',
            'max' => 'Enter the maximum value',
            'digits' => 'Enter the exact number of digits',
            'between_min' => 'Enter the minimum value',
            'between_max' => 'Enter the maximum value',
            'digits_between_min' => 'Enter the minimum digits',
            'digits_between_max' => 'Enter the maximum digits',
            'decimal_min_places' => 'Enter minimum decimal places',
            'decimal_max_places' => 'Enter maximum decimal places',
            'date_format' => 'Enter the date format (e.g., Y-m-d)',
            'date_comparison' => 'Enter a date (YYYY-MM-DD) or today/tomorrow/yesterday',
            'in_list' => 'Enter comma-separated values',
            'starts_ends_with' => 'Enter a value',
            'mimes' => 'Enter comma-separated MIME types (e.g., jpg,png,pdf)',
            'regex' => 'Enter a regular expression pattern',
            'same' => 'Enter the name of the field to match',
            'default' => 'Enter a value',
        ],
        'errors' => [
            'invalid_date_format' => 'Invalid date format. Use YYYY-MM-DD or today/tomorrow/yesterday.',
            'invalid_regex_pattern' => 'Invalid regex pattern.',
        ],
        'exceptions' => [
            'exactly_two_parameters' => 'This rule requires exactly 2 parameters.',
            'between_exactly_two_parameters' => 'Between requires exactly 2 parameters.',
            'digits_between_exactly_two_parameters' => 'Digits between requires exactly 2 parameters.',
            'decimal_exactly_two_parameters' => 'Decimal requires exactly 2 parameters.',
        ],
    ],
];
