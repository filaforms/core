<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Submission;

use Spatie\LaravelData\Data;

class SubmissionMetadata extends Data
{
    public function __construct(
        public ?string $referrer = null,
        public ?string $ipAddress = null,
        public ?string $userAgent = null,
    ) {}
}
