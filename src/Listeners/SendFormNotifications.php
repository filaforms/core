<?php

declare(strict_types=1);

namespace FilaForms\Core\Listeners;

use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Events\FormSubmitted;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Mail\FormSubmissionAutoResponse;
use FilaForms\Core\Mail\FormSubmissionNotification;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Support\Utils;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Listener for handling form submission notifications.
 */
class SendFormNotifications implements ShouldQueue
{
    /**
     * Handle the event.
     */
    public function handle(FormSubmitted $event): void
    {
        rescue(function () use ($event): void {
            when(Features::enabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN) &&
                 $event->form->notification_config->shouldSendEmail(),
                fn () => $this->sendEmailNotification($event->form, $event->submission));

            when(Features::enabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_AUTO_RESPONSE) &&
                 $event->form->notification_config->shouldSendAutoResponse(),
                fn () => $this->sendAutoResponse($event->form, $event->submission));

            when(Features::enabled(FilaFormsFeature::NOTIFICATIONS_IN_APP) &&
                 $event->form->notification_config->shouldSendApp(),
                fn () => $this->sendAppNotification($event->form, $event->submission));
        }, function (Throwable $exception) use ($event): mixed {
            Log::error('Failed to send form notification', [
                'form_id' => $event->form->id,
                'submission_id' => $event->submission->id,
                'error' => $exception->getMessage(),
            ]);

            return null;
        });
    }

    /**
     * Send email notification to administrator
     */
    private function sendEmailNotification(Form $form, FormSubmission $submission): void
    {
        $config = $form->notification_config;
        $adminEmails = $config->getAdminEmails();
        $ccEmails = $config->getCcEmails();
        $bccEmails = $config->getBccEmails();

        $message = Mail::to($adminEmails->toArray());

        if ($ccEmails->isNotEmpty()) {
            $message->cc($ccEmails->toArray());
        }

        if ($bccEmails->isNotEmpty()) {
            $message->bcc($bccEmails->toArray());
        }

        $message->send(app(FormSubmissionNotification::class, ['form' => $form, 'submission' => $submission]));

        Log::info('Form submission email sent', [
            'form_id' => $form->id,
            'submission_id' => $submission->id,
            'to' => $adminEmails->toArray(),
            'cc' => $ccEmails->toArray(),
            'bcc' => $bccEmails->toArray(),
        ]);
    }

    /**
     * Send auto-response email to form submitter
     */
    private function sendAutoResponse(Form $form, FormSubmission $submission): void
    {
        $config = $form->notification_config;
        $emailField = $config->autoResponseEmailField;

        if (! $emailField) {
            Log::warning('Auto-response email field not configured', ['form_id' => $form->id]);

            return;
        }

        // Get submitter email from submission data
        // Check both direct data and under custom_fields key
        $submitterEmail = $submission->data['custom_fields'][$emailField]
            ?? $submission->data[$emailField]
            ?? null;

        if (! $submitterEmail || ! filter_var($submitterEmail, FILTER_VALIDATE_EMAIL)) {
            Log::warning('Invalid or missing submitter email for auto-response', [
                'form_id' => $form->id,
                'submission_id' => $submission->id,
                'email_field' => $emailField,
                'submission_data_keys' => array_keys($submission->data ?? []),
            ]);

            return;
        }

        Mail::to($submitterEmail)->send(app(FormSubmissionAutoResponse::class, ['form' => $form, 'submission' => $submission]));

        Log::info('Auto-response email sent', [
            'form_id' => $form->id,
            'submission_id' => $submission->id,
            'recipient' => $submitterEmail,
        ]);
    }

    /**
     * Send app notification in Filament admin panel
     */
    private function sendAppNotification(Form $form, FormSubmission $submission): void
    {
        $userModel = Utils::getUserModel();

        if (! class_exists($userModel)) {
            Log::warning('User model class not found for app notifications', ['model' => $userModel]);

            return;
        }

        $userIds = $form->notification_config->getAppNotificationUsers();

        if ($userIds->isEmpty()) {
            Log::info('No users configured for app notifications', ['form_id' => $form->id]);

            return;
        }

        $users = $userModel::query()->whereKey($userIds->toArray())->get();

        $users->each(fn (mixed $user): mixed => Notification::make()
            ->title(__('filaforms::admin.notifications.new_submission.title'))
            ->body(__('filaforms::admin.notifications.new_submission.body', ['form_name' => $form->name]))
            ->success()
            ->actions([
                Action::make('view')
                    ->label(__('filaforms::admin.notifications.new_submission.view_button'))
                    ->url(FilaFormsPlugin::get()?->getFormUrl($form))
                    ->openUrlInNewTab(),
            ])
            ->sendToDatabase($user));

        Log::info('Form submission app notification sent', [
            'form_id' => $form->id,
            'submission_id' => $submission->id,
            'notified_users' => $users->count(),
        ]);
    }
}
