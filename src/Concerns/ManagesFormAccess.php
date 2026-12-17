<?php

declare(strict_types=1);

namespace FilaForms\Core\Concerns;

use FilaForms\Core\Actions\Session\GenerateSessionFingerprintAction;

trait ManagesFormAccess
{
    public function isAvailable(): bool
    {
        if (! $this->active) {
            return false;
        }

        $now = now();

        if ($this->starts_at && $now->isBefore($this->starts_at)) {
            return false;
        }

        return ! $this->ends_at || ! $now->isAfter($this->ends_at);
    }

    /**
     * Checks two independent limits:
     * 1. One per person: at most one submission per user/session
     * 2. Global capacity: total submissions across all users
     */
    public function hasReachedSubmissionLimit(?object $user = null): bool
    {
        if ($this->settings->experience->onePerPerson) {
            if ($user !== null) {
                return $this->submissions()
                    ->withoutGlobalScopes()
                    ->where('user_id', $user->id ?? $user->getKey())
                    ->exists();
            }

            $fingerprint = app(GenerateSessionFingerprintAction::class)->execute();

            return $this->submissions()
                ->withoutGlobalScopes()
                ->where('session_fingerprint', $fingerprint)
                ->whereNull('user_id')
                ->exists();
        }

        if ($this->settings->experience->hasSubmissionLimit()) {
            return $this->submissions()->withoutGlobalScopes()->count()
                >= $this->settings->experience->maxSubmissions;
        }

        return false;
    }
}
