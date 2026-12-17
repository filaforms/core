<?php

declare(strict_types=1);

namespace FilaForms\Core\Mail;

use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Support\FileStorage;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Auto-response mail sent to form submitters after successful submission.
 */
class FormSubmissionAutoResponse extends Mailable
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
        $subject = $config->autoResponseSubject ?? __('filaforms::public.emails.auto_response.subject');
        $subject = $this->replaceMergeTags($subject);

        $envelope = new Envelope(
            from: new Address($config->getFromEmail(), $config->getFromName()),
            subject: $subject,
        );

        if ($config->replyToEmail) {
            $envelope->replyTo([$config->replyToEmail]);
        }

        return $envelope;
    }

    public function content(): Content
    {
        $config = $this->form->notification_config;
        $rawMessage = $config->autoResponseMessage;
        $renderedMessage = null;

        if (filled($rawMessage)) {
            $renderedMessage = RichContentRenderer::make($rawMessage)
                ->mergeTags($this->buildMergeTagValues())
                ->toHtml();
        }

        return new Content(
            markdown: 'filaforms::mail.submission-auto-response',
            with: [
                'form' => $this->form,
                'submission' => $this->submission,
                'messageContent' => $renderedMessage,
            ],
        );
    }

    /**
     * @return array<string, string>
     */
    private function buildMergeTagValues(): array
    {
        $data = $this->submission->data ?? [];
        $customFields = $data['custom_fields'] ?? $data;
        $storage = app(FileStorage::class);
        $values = [];

        foreach ($customFields as $key => $value) {
            $file = $storage->resolve($value);

            if ($file && is_array($value)) {
                $values[$key] = $file['original_name'];
            } elseif (is_array($value)) {
                $sanitizedItems = array_map(
                    static fn (mixed $item): string => strip_tags((string) $item),
                    $value
                );
                $values[$key] = implode(', ', $sanitizedItems);
            } else {
                $values[$key] = strip_tags((string) $value);
            }
        }

        return $values;
    }

    private function replaceMergeTags(string $text): string
    {
        $values = $this->buildMergeTagValues();

        foreach ($values as $key => $value) {
            $text = str_replace(sprintf('{{ %s }}', $key), $value, $text);
        }

        return $text;
    }
}
