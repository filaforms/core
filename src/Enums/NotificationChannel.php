<?php

declare(strict_types=1);

namespace FilaForms\Core\Enums;

/**
 * Notification delivery channels for form submissions
 */
enum NotificationChannel: string
{
    case APP = 'app';
    case EMAIL = 'email';

    public function getLabel(): string
    {
        return match ($this) {
            self::APP => __('filaforms::enums.notification_channel.app.label'),
            self::EMAIL => __('filaforms::enums.notification_channel.email.label'),
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::APP => __('filaforms::enums.notification_channel.app.description'),
            self::EMAIL => __('filaforms::enums.notification_channel.email.description'),
        };
    }
}
