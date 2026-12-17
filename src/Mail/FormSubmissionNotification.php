<?php

declare(strict_types=1);

namespace FilaForms\Core\Mail;

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mail notification sent to administrators when a form is submitted.
 */
class FormSubmissionNotification extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Form $form,
        public readonly FormSubmission $submission,
    ) {}

    public function envelope(): Envelope
    {
        $config = $this->form->notification_config;
        $subject = $config->getResolvedSubject($this->form, $this->submission);

        $fromEmail = $config->getFromEmail();
        $fromName = $config->getFromName();

        return new Envelope(
            from: new Address($fromEmail, $fromName),
            replyTo: $this->resolveReplyTo(),
            subject: $subject,
        );
    }

    /** @return array<int, Address> */
    protected function resolveReplyTo(): array
    {
        $fields = $this->form->getFormSchema()->getAllFields();
        $emailField = $fields->toCollection()->first(fn (FormFieldData $field): bool => $field->type === 'email');

        if (! $emailField) {
            return [];
        }

        $data = $this->submission->data ?? [];
        $customFields = $data['custom_fields'] ?? [];
        $email = $customFields[$emailField->code] ?? $data[$emailField->code] ?? null;

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [];
        }

        return [new Address($email)];
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'filaforms::mail.submission-notification',
            with: [
                'form' => $this->form,
                'submission' => $this->submission,
                'adminUrl' => $this->getAdminUrl(),
            ],
        );
    }

    private function getAdminUrl(): ?string
    {
        return FilaFormsPlugin::get()?->getFormUrl($this->form);
    }
}
