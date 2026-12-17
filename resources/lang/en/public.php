<?php

declare(strict_types=1);

return [
    'buttons' => [
        'submit' => 'Submit',
        'next' => 'Next',
        'previous' => 'Previous',
        'submitting' => 'Submitting...',
        'back_to_home' => '← Return to home',
        'sign_in' => 'Sign in to continue',
        'continue' => 'Continue Now',
        'submit_another' => 'Submit Another Response',
        'undo' => 'Undo',
        'clear' => 'Clear',
    ],

    'messages' => [
        'success' => [
            'title' => 'Successfully Submitted!',
            'default' => '<h1 style="text-align: center;">Thank you!</h1><p style="text-align: center;">Your response has been received and saved.</p>',
            'redirecting' => 'Redirecting in',
            'seconds' => 'seconds...',
            'submitted_at' => 'Submitted on :time',
        ],
        'errors' => [
            'form_not_found' => 'Form not found',
            'access_restricted' => 'Access Restricted',
            'unavailable' => 'Form Unavailable',
            'authentication_required' => 'Please log in to access this form.',
            'form_unavailable' => 'This form is currently unavailable.',
            'form_not_started' => 'This form is not yet available. It will open on :date.',
            'form_ended' => 'This form closed on :date.',
            'form_inactive' => 'This form has been deactivated by the administrator.',
            'login_required' => 'Please log in to access this form.',
            'submission_limit_reached' => 'This form has reached its submission limit.',
            'form_full' => 'This form is no longer accepting submissions.',
            'submission_failed_title' => 'Submission Failed',
            'submission_failed_body' => 'An error occurred while processing your submission. Please try again.',
        ],
    ],

    'navigation' => [
        'home' => 'Home',
        'back' => 'Back',
    ],

    'form' => [
        'required_field' => 'This field is required',
        'loading' => 'Loading...',
        'processing' => 'Processing...',
        'validation' => [
            'phone' => 'Please enter a valid phone number in the format :format.',
            'unique' => 'This value has already been submitted for this field.',
        ],
    ],

    'confirmations' => [
        'clear_signature' => 'Are you sure you want to clear the signature?',
    ],

    'branding' => [
        'powered_by' => '',
    ],

    'metadata' => [
        'submitted_at' => 'Submitted:',
        'submitted_by' => 'Submitted by:',
        'guest_user' => 'Guest user',
    ],

    // Default Fallbacks
    'defaults' => [
        'submit_button' => 'Submit',
        'success_message' => 'Thank you for your submission!',
    ],

    // Email: Auto-Response
    'emails' => [
        'auto_response' => [
            'subject' => 'Thank you for your submission',
            'heading' => 'Thank You for Your Submission',
            'thank_you' => 'Thank you for your submission to **:form_name**.',
            'appreciate' => 'We appreciate your time and will review your submission promptly.',
            'form_label' => 'Form:',
            'submitted_label' => 'Submitted:',
            'thanks' => 'Thanks,',
        ],
    ],
    'date_format' => 'M j, Y \a\t g:i A',
];
