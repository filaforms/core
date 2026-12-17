<?php

declare(strict_types=1);

namespace FilaForms\Core\Enums;

/**
 * Enum defining available Fila Forms features
 * Minimal set for essential developer control
 */
enum FilaFormsFeature: string
{
    // Notification features
    case NOTIFICATIONS_EMAIL_ADMIN = 'notifications_email_admin';
    case NOTIFICATIONS_EMAIL_AUTO_RESPONSE = 'notifications_email_auto_response';
    case NOTIFICATIONS_IN_APP = 'notifications_in_app';

    // Field features
    case FIELD_UI_WIDTH_CONTROL = 'field_ui_width_control';
    case FIELD_CONDITIONAL_VISIBILITY = 'field_conditional_visibility';
    case FIELD_TYPE_LOCK = 'field_type_lock';

    // Analytics features
    case ANALYTICS = 'analytics';

    // Integration features
    case INTEGRATIONS = 'integrations';

    // System features
    case MULTI_TENANCY = 'multi_tenancy';

    // Submission features
    case SUBMISSION_SEQUENTIAL_NUMBER = 'submission_sequential_number';
    case SUBMISSION_DETAIL_PAGE = 'submission_detail_page';

    public function defaultEnabled(): bool
    {
        return match ($this) {
            self::ANALYTICS,
            self::FIELD_UI_WIDTH_CONTROL,
            self::FIELD_CONDITIONAL_VISIBILITY,
            self::FIELD_TYPE_LOCK => true,
            default => false,
        };
    }
}
