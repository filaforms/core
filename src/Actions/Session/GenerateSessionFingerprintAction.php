<?php

declare(strict_types=1);

namespace FilaForms\Core\Actions\Session;

/**
 * Action to generate privacy-compliant session fingerprints
 * Creates daily rotating hashes without storing personal data
 */
class GenerateSessionFingerprintAction
{
    /**
     * Generate privacy-compliant session fingerprint for anonymous users
     * Uses daily rotating hash without storing personal data
     */
    public function execute(): string
    {
        return hash(
            'sha256',
            session()->getId().
            config('app.key').
            now()->format('Y-m-d')
        );
    }
}
