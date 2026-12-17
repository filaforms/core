<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Experience;

use FilaForms\Core\Enums\NotificationChannel;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Configuration for form notification settings
 * Handles email and app notifications for form submissions
 */
#[MapName(SnakeCaseMapper::class)]
class NotificationConfigData extends Data
{
    public function __construct(
        public bool $enabled = false,

        /** @var array<string> */
        #[In(['app', 'email'])]
        public array $channels = [],

        /** @var array<string> */
        public array $adminEmails = [],

        /** @var array<int|string> App notification user IDs */
        public array $appNotificationUsers = [],

        // Email configuration
        #[StringType, Email, Max(255)]
        public ?string $fromEmail = null,

        #[StringType, Max(255)]
        public ?string $fromName = null,

        #[StringType, Max(255)]
        public ?string $replyToEmail = null,

        /** @var array<string> */
        public array $notifyCc = [],

        /** @var array<string> */
        public array $notifyBcc = [],

        public bool $customAdminSubject = false,

        #[StringType, Max(500)]
        public ?string $adminSubjectTemplate = null,

        #[StringType, Max(500)]
        public ?string $subject = null,

        // Auto-response to form submitter
        public bool $sendAutoResponse = false,

        #[StringType, Max(255)]
        public ?string $autoResponseEmailField = null,

        #[StringType, Max(500)]
        public ?string $autoResponseSubject = null,

        #[StringType, Max(2000)]
        public ?string $autoResponseMessage = null,
    ) {}

    public function getFromEmail(): string
    {
        return $this->fromEmail
            ?? config('filaforms.notifications.from_email')
            ?? config('mail.from.address')
            ?? 'noreply@example.com';
    }

    public function getFromName(): string
    {
        return $this->fromName
            ?? config('filaforms.notifications.from_name')
            ?? config('mail.from.name')
            ?? 'FilaForms';
    }

    public function shouldSendEmail(): bool
    {
        return $this->enabled &&
               in_array(NotificationChannel::EMAIL->value, $this->channels) &&
               $this->getAdminEmails()->isNotEmpty();
    }

    public function shouldSendApp(): bool
    {
        return $this->enabled && in_array(NotificationChannel::APP->value, $this->channels);
    }

    public function shouldSendAutoResponse(): bool
    {
        return $this->sendAutoResponse &&
               filled($this->autoResponseEmailField) &&
               filled($this->autoResponseMessage);
    }

    public function getAppNotificationUsers(): Collection
    {
        return collect($this->appNotificationUsers)->filter();
    }

    public function getAdminEmails(): Collection
    {
        $configEmails = config('filaforms.notifications.admin_emails', []);
        $emails = collect($this->adminEmails)->filter();

        return $emails->whenEmpty(fn () => collect($configEmails)->filter());
    }

    public function getCcEmails(): Collection
    {
        return collect($this->notifyCc)->filter();
    }

    public function getBccEmails(): Collection
    {
        return collect($this->notifyBcc)->filter();
    }

    public function getResolvedSubject(Form $form, FormSubmission $submission): string
    {
        if (! $this->customAdminSubject || blank($this->adminSubjectTemplate)) {
            return __('filaforms::admin.emails.admin_notification.subject_with_form', ['form_name' => $form->name]);
        }

        return str_replace(
            ['{form_name}', '{submission_id}', '{submission_number}', '{date}', '{domain}'],
            [
                $form->name,
                $submission->id,
                (string) ($submission->number ?? ''),
                now()->toFormattedDateString(),
                request()->getHost(),
            ],
            $this->adminSubjectTemplate,
        );
    }

    public static function createDefault(): self
    {
        return new self;
    }
}
