<?php

declare(strict_types=1);

return [
    'model_label' => 'Form',
    'model_plural_label' => 'Forms',

    'navigation' => [
        'group' => 'Fila Forms',
        'label' => 'Fila Forms',
        'plural_label' => 'Fila Forms',
    ],

    'pages' => [
        'list' => [
            'title' => 'Forms',
        ],
        'create' => [
            'title' => 'Create Form',
        ],
        'edit' => [
            'title' => 'Edit Form',
        ],
        'view' => [
            'title' => 'View',
        ],
    ],

    'form' => [
        'tabs' => [
            'setup' => 'Setup',
            'experience' => 'Experience',
            'notifications' => 'Notifications',
        ],

        'fieldsets' => [
            'form_details' => 'Form Details',
            'availability' => 'Availability',
            'display_interaction' => 'Display & Interaction',
            'user_feedback' => 'User Feedback',
            'notification_settings' => 'Notification Settings',
            'app_notifications' => 'App Notifications',
            'auto_response' => 'Auto-Response',
        ],

        'fields' => [
            'name' => [
                'label' => 'Form Name',
                'placeholder' => 'Contact Form',
            ],
            'slug' => [
                'label' => 'URL Slug',
                'placeholder' => 'contact-form',
                'help' => 'Used in the public URL for this form',
            ],
            'description' => [
                'label' => 'Description',
                'placeholder' => 'A form for users to get in touch...',
            ],
            'is_public' => [
                'label' => 'Public Form',
                'help' => 'Allow public access without login',
            ],
            'active' => [
                'label' => 'Active',
                'help' => 'Form is active and accepting submissions',
            ],
            'starts_at' => [
                'label' => 'Start Date',
                'help' => 'When form opens (optional)',
            ],
            'ends_at' => [
                'label' => 'End Date',
                'help' => 'When form closes (optional)',
            ],
            'one_per_person' => [
                'label' => 'One Per Person',
                'help' => 'When enabled, each person can only submit once',
            ],
            'display_mode' => [
                'label' => 'Form Display Mode',
                'help' => 'How the form appears to users',
            ],
            'form_layout' => [
                'label' => 'Form Layout',
                'help' => 'How labels and fields are arranged',
            ],
            'submit_button_text' => [
                'label' => 'Submit Button Text',
                'placeholder' => 'Submit',
                'help' => 'Text displayed on the final submit button',
            ],
            'success_message' => [
                'label' => 'Success Message',
                'placeholder' => 'Thank you! Your form has been submitted successfully.',
                'help' => 'Message shown after successful submission',
            ],
            'post_submit_action' => [
                'label' => 'Action After Submit',
                'help' => 'What happens after a user submits the form',
            ],
            'enable_notifications' => [
                'label' => 'Enable Notifications',
                'help' => 'Get notified when someone submits this form',
            ],
            'notification_emails' => [
                'label' => 'Notification Emails',
                'placeholder' => 'admin@example.com',
                'help' => 'Enter email addresses to notify (press Enter after each email)',
            ],
            'notify_cc' => [
                'label' => 'CC',
                'placeholder' => 'Enter email addresses and press enter/tab/space.',
                'help' => 'CC recipients will see other recipients',
            ],
            'notify_bcc' => [
                'label' => 'BCC',
                'placeholder' => 'Enter email addresses and press enter/tab/space.',
                'help' => 'BCC recipients are hidden from other recipients',
            ],
            'custom_admin_subject' => [
                'label' => 'Custom Notification Subject',
                'help' => 'Customize the email subject line for admin notifications',
            ],
            'admin_subject_template' => [
                'label' => 'Subject Template',
                'placeholder' => 'New submission: {form_name}',
                'help' => 'Available variables: {form_name}, {submission_number}, {submission_id}, {date}, {domain}',
                'default' => 'New submission: {form_name}',
            ],
            'app_notification_users' => [
                'label' => 'App Notification Users',
                'help' => 'Select users to receive in-app notifications when forms are submitted',
            ],
            'send_auto_response' => [
                'label' => 'Send Auto-Response',
                'help' => 'Send automatic confirmation email to form submitters',
            ],
            'auto_response_email_field' => [
                'label' => 'Email Field',
                'help' => 'Select which form field contains the recipient email address',
            ],
            'auto_response_subject' => [
                'label' => 'Auto-Response Subject',
                'placeholder' => 'Thank you for your submission',
                'default' => 'Thank you for your submission',
                'help' => 'Subject line for confirmation emails',
                'merge_tags_help' => 'Use {{ field_code }} to insert submitted values (e.g., {{ first_name }})',
            ],
            'auto_response_message' => [
                'label' => 'Auto-Response Message',
                'placeholder' => 'We have received your submission and will get back to you soon.',
                'help' => 'Message body for confirmation emails',
                'merge_tags_help' => 'Use the merge tags panel or type {{ to insert form field values',
            ],
        ],
    ],

    // Form Schema Configuration
    'form_schema' => [
        'redirect_url' => [
            'label' => 'Redirect URL',
            'placeholder' => 'External Link',
            'help' => 'Enter a full and valid URL, e.g. https://example.com',
        ],
        'notification_channels' => [
            'label' => 'Notification Methods',
        ],
        'email_field_options' => [
            'save_first' => 'Save the form first, then add email field to enable auto-response',
            'no_fields' => 'No email fields available - add to your form first',
            'unable_load' => 'Unable to load fields - please try refreshing the page',
        ],
        'validation' => [
            'invalid_email' => "The email '%s' is not a valid email address.",
        ],
    ],

    // User Search (Common)
    'user_search' => [
        'prompt' => 'Search users...',
        'no_results' => 'No users found',
        'searching' => 'Searching...',
    ],

    'table' => [
        'columns' => [
            'name' => 'Name',
            'slug' => 'Slug',
            'public_url' => 'Public URL',
            'public' => 'Public',
            'active' => 'Active',
            'display_mode' => 'Mode',
            'submissions_count' => 'Submissions',
            'starts_at' => 'Start Date',
            'ends_at' => 'End Date',
            'created_at' => 'Created',
            'updated_at' => 'Updated',
        ],

        'filters' => [
            'public' => 'Public Access',
            'active' => 'Active Status',
            'display_mode' => 'Display Mode',
            'has_submissions' => 'Has Submissions',
        ],

        'empty_states' => [
            'no_forms' => [
                'heading' => 'No forms yet',
                'description' => 'Get started by creating your first form.',
            ],
        ],
    ],

    'submissions' => [
        'columns' => [
            'id' => 'ID',
            'user' => 'User',
            'form' => 'Form',
            'submitted_at' => 'Submitted At',
        ],

        'filters' => [
            'registered_users_only' => 'Registered Users Only',
            'anonymous_only' => 'Anonymous Only',
            'date' => [
                'from' => 'From',
                'until' => 'Until',
            ],
        ],

        'default_user' => 'Anonymous',

        'actions' => [
            'copy_id' => 'Copy Submission ID',
            'copy_id_success' => 'Submission ID copied to clipboard',
        ],

        'empty_states' => [
            'no_submissions' => [
                'heading' => 'No submissions yet',
                'description' => 'Share your form to start collecting responses.',
            ],
            'no_form_selected' => [
                'heading' => 'No forms selected',
                'description' => 'Select a form to view its submissions.',
            ],
        ],
    ],

    'actions' => [
        'share' => 'Share',
        'preview' => 'Preview Form',
        'copy_url' => 'Copy Public URL',
        'view_submissions' => 'View Submissions',
        'export_submissions' => 'Export Submissions',
    ],

    'components' => [
        'copyable_tags' => [
            'copy' => 'Copy',
            'copied' => 'Copied!',
        ],
    ],

    'notifications' => [
        'url_copied' => 'Form URL copied to clipboard',
        'form_created' => 'Form created successfully',
        'form_updated' => 'Form updated successfully',
        'form_deleted' => 'Form deleted successfully',
        'field_duplicated' => 'Field duplicated',
        'exclusive_group_limit' => 'Only one field of this type is allowed per form.',
        'new_submission' => [
            'title' => 'New Form Submission',
            'body' => 'New submission received for: :form_name',
            'view_button' => 'View Submission',
        ],
    ],

    'empty_states' => [
        'no_sections' => [
            'heading' => 'No sections yet',
            'description' => 'Create your first section to start building your form. Sections help organize your fields into logical groups.',
        ],
        'no_sections_yet' => 'No sections yet',
        'no_sections_description' => 'Start building your form by creating your first section or load a pre-built template. Sections help organize your fields into logical groups.',
        'no_templates_found' => 'No templates found',
        'no_templates_match_prefix' => 'No templates match',
        'no_templates_match_suffix' => 'Try a different search term.',
    ],

    'buttons' => [
        'save' => 'Save',
        'cancel' => 'Cancel',
        'create' => 'Create',
        'update' => 'Update',
        'delete' => 'Delete',
        'save_and_close' => 'Save & Close',
        'open_form' => 'Open Form',
        'clear_search' => 'Clear search',
    ],

    'tooltips' => [
        'click_to_edit' => 'Click to edit',
        'hide_field' => 'Hide field',
        'show_field' => 'Show field',
        'duplicate_field' => 'Duplicate field',
        'advanced_edit' => 'Advanced edit',
        'delete_field' => 'Delete field',
        'toggle_section' => 'Toggle section',
    ],

    'placeholders' => [
        'enter_field_label' => 'Enter field label',
        'drop_fields_here' => 'Drop fields here',
    ],

    'labels' => [
        'required' => 'Required',
        'hidden' => 'Hidden',
    ],

    'headings' => [
        'builder' => 'Builder',
        'preview' => 'Preview',
    ],

    'share_modal' => [
        'title' => 'Share & Access',
        'description' => 'Configure form availability, submission rules, and access the public URL.',
        'sections' => [
            'availability' => 'Form Availability',
            'submission_rules' => 'Submission Rules',
            'public_url' => 'Public Form URL',
        ],
        'url_description' => 'Share this URL to allow users to access your form.',
        'submission_limit' => [
            'label' => 'Total Capacity',
            'help' => 'Maximum total submissions across all users (blank = unlimited)',
        ],
        'form_url' => [
            'label' => 'Form URL',
        ],
        'form_closed_message' => [
            'label' => 'Form Closed Message',
            'help' => 'Message shown when the form is full or past its end date (leave blank for default)',
        ],
        'copied' => 'Copied!',
    ],

    // Validation rules
    'validation' => [
        'fieldset_heading' => 'Field Validation',
        'required' => [
            'label' => 'Required Field',
            'help' => 'Users must fill this field',
        ],
        'unique' => [
            'label' => 'Unique Values Only',
            'help' => 'Prevent duplicate submissions with same value for this field',
        ],
        'min_length' => [
            'label' => 'Minimum Length',
            'help' => 'Minimum number of characters',
            'placeholder' => 'e.g. 3',
        ],
        'max_length' => [
            'label' => 'Maximum Length',
            'help' => 'Maximum number of characters',
            'placeholder' => 'e.g. 255',
        ],
        'min_value' => [
            'label' => 'Minimum Value',
            'help' => 'Smallest allowed number',
            'placeholder' => 'e.g. 0',
        ],
        'max_value' => [
            'label' => 'Maximum Value',
            'help' => 'Largest allowed number',
            'placeholder' => 'e.g. 100',
        ],
        'url_format' => [
            'label' => 'Validate URL Format',
            'help' => 'Ensure valid URL format',
        ],
        'at_least_one_option_required' => 'This field type requires at least one option with a value.',
        'field_label_required' => 'Field label is required.',
        'field_label_max_length' => 'Field label must not be greater than 255 characters.',
    ],

    // Visibility conditions
    'visibility' => [
        'fieldset_heading' => 'Conditional Visibility',
        'mode' => [
            'label' => 'Visibility Mode',
        ],
        'logic' => [
            'label' => 'Condition Logic',
        ],
        'always_save' => [
            'label' => 'Always Save Value',
            'help' => 'Save field value even when hidden',
        ],
        'conditions' => [
            'label' => 'Visibility Conditions',
            'add_condition' => 'Add Condition',
            'at_least_one_required' => 'At least one condition is required when using conditional visibility.',
        ],
        'field' => [
            'label' => 'Field',
        ],
        'operator' => [
            'label' => 'Operator',
        ],
        'value' => [
            'label' => 'Value',
        ],
        'placeholders' => [
            'select_field_first' => 'Select a field first',
            'select_operator_first' => 'Select an operator first',
            'enter_comparison_value' => 'Enter comparison value',
            'select_option' => 'Select an option',
            'select_one_or_more' => 'Select one or more options',
            'enter_number' => 'Enter a number',
            'enter_date' => 'Enter a date (YYYY-MM-DD)',
            'toggle_value' => 'Toggle value',
        ],
    ],

    // Field form
    'field_form' => [
        'tabs' => [
            'general' => 'General',
            'validation' => 'Validation',
            'visibility' => 'Visibility',
        ],
        'field_label' => [
            'label' => 'Field Label',
        ],
        'field_type' => [
            'label' => 'Field Type',
            'locked_help' => 'Field type cannot be changed after creation to protect existing submission data. To use a different type, add a new field and remove this one.',
        ],
        'placeholder_text' => [
            'label' => 'Placeholder Text',
            'placeholder' => 'Example text shown in empty fields',
        ],
        'description_help' => [
            'label' => 'Description / Help Text',
            'placeholder' => 'Additional information shown to users',
        ],
        'field_settings' => [
            'heading' => 'Field Settings',
        ],
        'field_options' => [
            'label' => 'Field Options',
            'add_option' => 'Add Option',
            'option_value_placeholder' => 'Option value (e.g. red, large, yes)',
            'table_columns' => [
                'color' => 'Color',
                'value' => 'Value',
            ],
        ],
        'searchable' => [
            'label' => 'Searchable',
            'help' => 'Include this field in form search functionality',
        ],
        'enable_option_colors' => [
            'label' => 'Enable Option Colors',
            'help' => 'Allow color-coded options for better visual organization',
        ],
        'default_value' => [
            'label' => 'Default value',
            'help' => 'Pre-fills this field when the form is opened.',
            'validation' => [
                'single_required' => 'Field type :type requires a single default value.',
                'must_reference_option' => "Default value ':value' must reference an existing option for field type :type.",
                'number_numeric' => 'Default value for number field must be numeric.',
                'boolean_zero_one' => "Default value for :type field must be '0' or '1'.",
                'date_format' => 'Default value for date field must be in YYYY-MM-DD format.',
                'datetime_format' => 'Default value for date-time field must be in YYYY-MM-DD HH:MM:SS format.',
            ],
        ],
    ],

    // Line items field type
    'line_items' => [
        'label' => 'Line Items',
        'add_line_item' => 'Add Line Item',
        'fallback_field_label' => 'Field',
        'default_options' => [
            'option_1' => 'Option 1',
            'option_2' => 'Option 2',
        ],
        'template' => [
            'label' => 'Template',
            'help' => 'Pre-built field structure',
        ],
        'min_items' => [
            'label' => 'Min Items',
            'help' => 'Minimum required',
        ],
        'max_items' => [
            'label' => 'Max Items',
            'help' => 'Maximum allowed',
        ],
        'custom_fields' => [
            'label' => 'Custom Fields',
            'help' => 'Define your field structure',
            'add_field' => 'Add Field',
        ],
        'nested_field' => [
            'field_label' => [
                'label' => 'Field Label',
                'placeholder' => 'Field Label',
            ],
            'field_type' => [
                'label' => 'Field Type',
            ],
            'required' => [
                'label' => 'Required',
            ],
            'dropdown_options' => [
                'label' => 'Dropdown Options',
                'help' => 'Add options for this dropdown field',
                'add_option' => 'Add Option',
                'placeholder' => 'Option value',
            ],
        ],
        'templates' => [
            'invoice_items' => 'Invoice Items (Description, Qty, Price, Total)',
            'order_items' => 'Order Items (Product, SKU, Qty, Price, Total)',
            'expense_items' => 'Expense Items (Category, Description, Amount, Date)',
            'attendees' => 'Event Attendees (Name, Email, Phone, Meal)',
            'shipping_items' => 'Shipping Items (Item, Weight, Dimensions, Value)',
            'custom' => 'Custom Structure',
        ],
        'template_fields' => [
            'invoice_items' => [
                'description' => [
                    'label' => 'Description',
                    'placeholder' => 'Item or service description',
                ],
                'quantity' => 'Qty',
                'unit_price' => 'Unit Price',
                'total' => 'Total',
            ],
            'order_items' => [
                'product' => 'Product',
                'sku' => [
                    'label' => 'SKU',
                    'placeholder' => 'Product code',
                ],
                'quantity' => 'Quantity',
                'unit_price' => 'Unit Price',
                'total' => 'Total',
            ],
            'expense_items' => [
                'category' => [
                    'label' => 'Category',
                    'options' => [
                        'travel' => 'Travel',
                        'meals' => 'Meals',
                        'supplies' => 'Supplies',
                        'other' => 'Other',
                    ],
                ],
                'description' => 'Description',
                'amount' => 'Amount',
                'date' => 'Date',
            ],
            'attendees' => [
                'name' => 'Full Name',
                'email' => 'Email',
                'phone' => [
                    'label' => 'Phone',
                    'placeholder' => '+1 (555) 123-4567',
                ],
                'meal_preference' => [
                    'label' => 'Meal',
                    'options' => [
                        'vegetarian' => 'Vegetarian',
                        'vegan' => 'Vegan',
                        'regular' => 'Regular',
                        'gluten_free' => 'Gluten-Free',
                    ],
                ],
            ],
            'shipping_items' => [
                'item' => 'Item',
                'weight' => 'Weight (lbs)',
                'dimensions' => [
                    'label' => 'Dimensions',
                    'placeholder' => 'L x W x H',
                ],
                'value' => 'Declared Value',
            ],
        ],
        'field_types' => [
            'text' => 'Text Input',
            'number' => 'Number',
            'currency' => 'Currency',
            'email' => 'Email',
            'date' => 'Date',
            'select' => 'Dropdown',
        ],
        'table_column_no_items' => 'No items',
        'select_placeholder' => 'Select...',
    ],

    // Messages
    'messages' => [
        'field_deleted' => 'Field deleted',
        'section_added' => 'New section has been created successfully.',
        'submission_failed' => 'An error occurred while processing your submission. Please try again.',
        'no_users_found' => 'No users found',
    ],

    // Infolist sections
    'infolist' => [
        'form_details' => 'Form Details',
        'availability' => 'Availability',
        'form_name' => 'Form Name',
        'form_slug_copied' => 'Form slug copied',
        'no_description_provided' => 'No description provided',
        'public' => 'Public',
        'active' => 'Active',
        'start_date' => 'Start Date',
        'end_date' => 'End Date',
        'not_set' => 'Not set',
    ],

    // Analytics
    'common' => [
        'yes' => 'Yes',
        'no' => 'No',
        'empty' => '(empty)',
    ],

    'analytics' => [
        'no_start_date' => 'No start date',
        'no_end_date' => 'No end date',
        'views' => 'Views',
        'starts' => 'Starts',
        'submissions' => 'Submissions',
        'completion_rate' => 'Completion Rate',
        'avg_time_complete' => 'Avg. Time to Complete',
        'duration' => [
            'not_available' => 'N/A',
            'seconds_short' => 's',
            'minutes_short' => 'm',
            'hours_short' => 'h',
            'minutes_seconds' => '%sm %ds',
            'hours_minutes' => '%sh %sm',
        ],
    ],

    // Infolist Sections
    'infolist_sections' => [
        'details' => 'Details',
        'analytics' => 'Analytics',
    ],

    // Section management
    'sections' => [
        'add_section' => 'Add Section',
        'new_section_title' => 'New Section',
        'section_added' => 'Section Added',
        'edit_section' => 'Edit Section',
        'delete_section' => 'Delete Section',
        'section_name' => 'Section Name',
        'description' => 'Description',
        'delete_section_confirmation' => 'Are you sure you want to delete this section?',
        'delete_section_field_warning' => 'This will permanently remove :count field and all its data from :submissions existing form submissions.|This will permanently remove :count fields and all their data from :submissions existing form submissions.',
        'delete_section_field_only' => 'This will permanently remove :count field.|This will permanently remove :count fields.',
        'delete_section_cannot_undo' => 'This action cannot be undone.',
        'copy_suffix' => ' (Copy)',
    ],

    // Field management
    'fields' => [
        'add_field' => 'Add Field',
        'edit_field' => 'Edit Field',
        'delete_field' => [
            'heading' => 'Delete Field',
            'confirm_with_submissions' => 'Are you sure? This will remove the field and its data from %d submissions.',
            'confirm_no_submissions' => 'Are you sure you want to delete this field?',
            'referenced_by_warning' => 'Heads up: %s reference this field in visibility conditions and will become hidden after deletion.',
            'submit_button' => 'Yes, delete it',
        ],
        'duplicate_field' => 'Duplicate Field',
    ],

    // Form builder
    'form_builder' => [
        'live_preview' => 'Live Preview',
        'form_structure' => 'Form Structure',
        'navigation_label' => 'Form Builder',
    ],

    // Template Management
    'templates' => [
        'navigation_label' => 'Templates',
        'page_title' => 'Templates',
        'page_description' => 'Browse pre-built form templates to quickly create new forms.',
        'category_all' => 'All',
        'fields' => 'fields',
        'sections' => 'sections',
        'no_results' => 'No templates found.',
        'use_template' => 'Use Template',
        'preview_heading' => 'Form Preview',
        'search_prompt' => 'Search templates by name, category, or description...',
        'info_format' => ':sections sections • :fields fields',
        'load_template' => [
            'label' => 'Load Template',
            'modal_heading' => 'Choose Form Template',
            'modal_description' => '⚠️ Warning: This will replace your entire form structure. All existing sections and fields will be removed.',
            'submit_button' => 'Replace Form with Template',
            'cancel_button' => 'Cancel',
        ],
        'notifications' => [
            'loaded_title' => 'Template Loaded',
            'loaded_body' => 'Form structure has been updated with the selected template.',
            'created_title' => 'Form created from template',
        ],
    ],

    // Field Types
    'field_types' => [
        'text' => ['label' => 'Text'],
        'textarea' => ['label' => 'Textarea'],
        'number' => ['label' => 'Number'],
        'email' => ['label' => 'Email'],
        'phone' => ['label' => 'Phone Number'],
        'link' => [
            'label' => 'Link',
            'placeholder' => 'External Link',
        ],
        'date' => ['label' => 'Date'],
        'date_time' => ['label' => 'Date and Time'],
        'select' => ['label' => 'Select'],
        'multi_select' => ['label' => 'Multi Select'],
        'radio' => ['label' => 'Radio'],
        'checkbox' => ['label' => 'Checkbox'],
        'checkbox_list' => ['label' => 'Checkbox List'],
        'toggle' => ['label' => 'Toggle'],
        'toggle_buttons' => ['label' => 'Toggle Buttons'],
        'color_picker' => ['label' => 'Color Picker'],
        'file_upload' => [
            'label' => 'File Upload',
            'placeholder' => 'Choose a file or drag and drop',
        ],
        'rich_editor' => ['label' => 'Rich Editor'],
        'markdown_editor' => ['label' => 'Markdown Editor'],
        'tags_input' => ['label' => 'Tags Input'],
        'currency' => ['label' => 'Currency'],
        'signature' => [
            'label' => 'Signature',
            'placeholder' => 'Sign here',
        ],
        'section_divider' => [
            'label' => 'Section Divider',
        ],
        'search' => [
            'prompt' => 'Search field types...',
            'no_results' => 'No field types found',
            'searching' => 'Searching...',
        ],
    ],

    // Form Preview
    'preview' => [
        'title' => 'Preview',
        'wizard_title' => 'Wizard Preview',
        'form_title' => 'Form Preview',
        'empty_state' => 'Add sections and fields to see the live preview',
    ],

    // Submission View (modal + detail page)
    'submission_view' => [
        'modal_heading' => 'Submission #:id',
        'submitted_by' => 'Submitted By',
        'submitted_at' => 'Submitted At',
        'page_heading' => 'Submission #:number',
        'section_details' => 'Submission Details',
        'section_metadata' => 'Request Metadata',
        'referrer' => 'Referrer',
        'ip_address' => 'IP Address',
        'user_agent' => 'User Agent',
        'not_available' => '—',
        'back' => 'Back',
    ],

    // Export
    'export' => [
        'columns' => [
            'submission_id' => 'Submission ID',
            'user' => 'User',
            'submitted_at' => 'Submitted At',
        ],
        'notifications' => [
            'completed' => 'Your form submissions export has completed and :count :rows exported.',
            'failed' => ':count :rows failed to export.',
        ],
        'row_unit' => 'row|rows',
    ],

    // Email: Admin Notification
    'emails' => [
        'admin_notification' => [
            'subject' => 'New form submission received',
            'subject_with_form' => 'New submission for :form_name',
            'heading' => 'New Form Submission',
            'hello' => 'Hello!',
            'received' => 'You have received a new submission for **:form_name**.',
            'submitted_label' => 'Submitted:',
            'submitted_by_label' => 'Submitted by:',
            'guest_user' => 'Guest user',
            'view_button' => 'View in Admin Panel',
            'thanks' => 'Thanks,',
        ],
    ],
];
