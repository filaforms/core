<?php

declare(strict_types=1);

namespace FilaForms\Core\Actions\Form;

use FilaForms\Core\Support\Utils;

/**
 * Action to check if honeypot field has been triggered by bots
 * Returns true if honeypot is triggered (bot detected)
 */
class CheckHoneypotAction
{
    /**
     * Check if honeypot has been triggered
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): bool
    {
        // If honeypot is disabled, consider it not triggered
        if (! Utils::isHoneypotEnabled()) {
            return false;
        }

        $honeypotField = Utils::getHoneypotFieldName();

        // Honeypot is triggered if the field has any value
        return ! empty($data[$honeypotField] ?? '');
    }

    /**
     * Get the honeypot field name from config
     */
    public function getFieldName(): string
    {
        return Utils::getHoneypotFieldName();
    }

    /**
     * Check if honeypot protection is enabled
     */
    public function isEnabled(): bool
    {
        return Utils::isHoneypotEnabled();
    }
}
