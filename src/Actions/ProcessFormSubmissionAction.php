<?php

declare(strict_types=1);

namespace FilaForms\Core\Actions;

use FilaForms\Core\Actions\Session\GenerateSessionFingerprintAction;
use FilaForms\Core\Contracts\FieldTypeInterface;
use FilaForms\Core\Data\Submission\SubmissionMetadata;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Events\FormSubmitted;
use FilaForms\Core\FilaForms;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Services\FieldTypeManager;
use FilaForms\Core\Support\Features;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Throwable;

/**
 * Action for processing form submissions.
 * Handles data persistence and submission events.
 */
class ProcessFormSubmissionAction
{
    public function __construct(
        private GenerateSessionFingerprintAction $sessionFingerprintAction,
        private FieldTypeManager $fieldTypeManager,
    ) {}

    /**
     * Execute the action to process a validated form submission.
     *
     * @param  array<string, mixed>  $validatedData
     *
     * @throws Throwable
     */
    public function execute(Form $form, array $validatedData, int|string|null $userId = null): Model
    {
        return DB::transaction(function () use ($form, $validatedData, $userId) {
            $processedData = $this->processFieldValues($validatedData, $form);

            $submissionModel = FilaForms::submissionModel();

            $isIdentifiedUser = ! in_array($userId, [null, 0, ''], true);

            $submission = $submissionModel::create([
                'form_id' => $form->id,
                'user_id' => $userId,
                'session_fingerprint' => $isIdentifiedUser ? null : $this->sessionFingerprintAction->execute(),
                'data' => $processedData,
                'metadata' => $this->captureMetadata(),
            ]);

            if (Features::enabled(FilaFormsFeature::SUBMISSION_SEQUENTIAL_NUMBER)) {
                $this->assignSequentialNumber($submission);
            }

            Event::dispatch(new FormSubmitted($form, $submission));

            return $submission;
        });
    }

    private function captureMetadata(): SubmissionMetadata
    {
        $request = request();
        $referrer = $request->header('referer', '');
        $userAgent = $request->userAgent() ?? '';

        return new SubmissionMetadata(
            referrer: $referrer !== '' ? mb_substr($referrer, 0, 512) : null,
            ipAddress: $request->ip(),
            userAgent: $userAgent !== '' ? mb_substr($userAgent, 0, 1000) : null,
        );
    }

    /**
     * Assign the next sequential number to a submission.
     */
    private function assignSequentialNumber(Model $submission): void
    {
        $submissionModel = FilaForms::submissionModel();
        $max = $submissionModel::query()->max('number') ?? 0;
        $submission->update(['number' => $max + 1]);
    }

    /**
     * Delegate value processing to each field type.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function processFieldValues(array $data, Form $form): array
    {
        $customFields = $data['custom_fields'] ?? [];

        if (empty($customFields)) {
            return $data;
        }

        $formSchema = $form->getFormSchema();

        foreach ($formSchema->getAllFields() as $field) {
            $value = $customFields[$field->code] ?? null;

            if ($value === null) {
                continue;
            }

            $instance = $this->fieldTypeManager->getFieldTypeInstance($field->type);

            if ($instance instanceof FieldTypeInterface) {
                $data['custom_fields'][$field->code] = $instance->processSubmissionValue(
                    $value,
                    $form,
                    $field->code,
                );
            }
        }

        return $data;
    }
}
