<?php

declare(strict_types=1);

namespace FilaForms\Core\Services;

use FilaForms\Core\Enums\FormEventType;
use FilaForms\Core\FilaForms;
use FilaForms\Core\Models\Form;

final class FormAnalyticsService
{
    /**
     * Generate session fingerprint for tracking
     */
    public static function getSessionFingerprint(): string
    {
        $sessionId = session()->getId() ?: request()->ip().request()->userAgent();

        return hash('xxh64', $sessionId);
    }

    /**
     * Track form view (once per session)
     */
    public static function trackView(Form $form): void
    {
        self::ensureViewed($form, self::getSessionFingerprint());
    }

    /**
     * Track form start (ensures viewed, then tracks start)
     */
    public static function trackStart(Form $form): void
    {
        $sessionFingerprint = self::getSessionFingerprint();

        // Implied progression: must have viewed to start
        self::ensureViewed($form, $sessionFingerprint);
        self::ensureStarted($form, $sessionFingerprint);
    }

    /**
     * Track form submission (ensures full funnel progression)
     */
    public static function trackSubmit(Form $form): void
    {
        $sessionFingerprint = self::getSessionFingerprint();

        // Implied progression: submit implies viewed and started
        self::ensureViewed($form, $sessionFingerprint);
        self::ensureStarted($form, $sessionFingerprint);
        self::ensureSubmitted($form, $sessionFingerprint);
    }

    /**
     * Ensure session has viewed (track once per session)
     */
    private static function ensureViewed(Form $form, string $sessionFingerprint): void
    {
        $eventModel = FilaForms::eventModel();
        $existingView = $eventModel::where('form_id', $form->id)
            ->where('session_fingerprint', $sessionFingerprint)
            ->where('event', FormEventType::VIEW)
            ->exists();

        if (! $existingView) {
            $eventModel::track($form->id, FormEventType::VIEW, $sessionFingerprint);
        }
    }

    /**
     * Ensure session has started (track once per session)
     */
    private static function ensureStarted(Form $form, string $sessionFingerprint): void
    {
        $eventModel = FilaForms::eventModel();
        $existingStart = $eventModel::where('form_id', $form->id)
            ->where('session_fingerprint', $sessionFingerprint)
            ->where('event', FormEventType::START)
            ->exists();

        if (! $existingStart) {
            $eventModel::track($form->id, FormEventType::START, $sessionFingerprint);
        }
    }

    /**
     * Ensure session has submitted (track once per session)
     */
    private static function ensureSubmitted(Form $form, string $sessionFingerprint): void
    {
        $eventModel = FilaForms::eventModel();
        $existingSubmit = $eventModel::where('form_id', $form->id)
            ->where('session_fingerprint', $sessionFingerprint)
            ->where('event', FormEventType::SUBMIT)
            ->exists();

        if (! $existingSubmit) {
            $eventModel::track($form->id, FormEventType::SUBMIT, $sessionFingerprint);
        }
    }

    /**
     * Check if session has already started for this form
     */
    public static function hasSessionStarted(Form $form): bool
    {
        $eventModel = FilaForms::eventModel();

        return $eventModel::where('form_id', $form->id)
            ->where('session_fingerprint', self::getSessionFingerprint())
            ->where('event', FormEventType::START)
            ->exists();
    }

    /**
     * Get formatted time duration
     */
    public static function formatDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return (string) __('filaforms::admin.analytics.duration.not_available');
        }

        if ($seconds < 60) {
            return $seconds.__('filaforms::admin.analytics.duration.seconds_short');
        }

        if ($seconds < 3600) {
            $minutes = floor($seconds / 60);
            $remainingSeconds = $seconds % 60;

            return $remainingSeconds > 0
                ? sprintf((string) __('filaforms::admin.analytics.duration.minutes_seconds'), $minutes, $remainingSeconds)
                : $minutes.__('filaforms::admin.analytics.duration.minutes_short');
        }

        $hours = floor($seconds / 3600);
        $remainingMinutes = floor(($seconds % 3600) / 60);

        return $remainingMinutes > 0
            ? sprintf((string) __('filaforms::admin.analytics.duration.hours_minutes'), $hours, $remainingMinutes)
            : $hours.__('filaforms::admin.analytics.duration.hours_short');
    }
}
