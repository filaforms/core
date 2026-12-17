<?php

declare(strict_types=1);

namespace FilaForms\Core\Events;

use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event fired when a form is successfully submitted.
 * Can be used for notifications, integrations, analytics, etc.
 */
class FormSubmitted
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly Form $form,
        public readonly FormSubmission $submission,
    ) {}
}
