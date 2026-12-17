<?php

declare(strict_types=1);

namespace FilaForms\Core\Livewire;

use Exception;
use FilaForms\Core\Actions\Form\CheckHoneypotAction;
use FilaForms\Core\Actions\ProcessFormSubmissionAction;
use FilaForms\Core\Data\Experience\FormExperienceData;
use FilaForms\Core\Data\Fields\FieldTypeData;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Enums\FormSectionType;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Services\ComponentFactory;
use FilaForms\Core\Services\FieldTypeManager;
use FilaForms\Core\Services\FormAnalyticsService;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Support\FormSchemaAdapter;
use FilaForms\Core\Support\Utils;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component as LivewireComponent;

/**
 * Universal form renderer that works in two modes:
 * - With Form model: Database-backed forms with analytics and submissions
 * - Standalone mode: JSON-based forms, event-driven, no database required
 *
 * @property-read Schema $form
 */
class FormRenderer extends LivewireComponent implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    private const string CUSTOM_FIELDS_KEY = 'custom_fields';

    private const string TIMESTAMP_FIELD = '_form_start_time';

    private const string SUBMISSION_EVENT = 'form-submitted';

    #[Locked]
    public ?string $pendingPaymentSubmissionId = null;

    #[Locked]
    public ?string $postSubmissionComponent = null;

    /** @var array<int, string> */
    #[Locked]
    public array $postSubmissionScripts = [];

    public ?Form $formRecord = null;

    /** @var array<string, mixed>|null */
    public ?array $formSchema = null;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    private ?FormSchemaAdapter $adapter = null;

    private ?FormExperienceData $experience = null;

    /**
     * @param  array<string, mixed>|string|null  $formSchema
     * @param  array<string, mixed>|null  $initialData  Field-code-keyed data to prefill the form with
     */
    public function mount(?Form $formRecord = null, array|string|null $formSchema = null, ?array $initialData = null): void
    {
        if ($formRecord instanceof Form && $formRecord->exists) {
            $this->formRecord = $formRecord;

            if (Features::enabled(FilaFormsFeature::ANALYTICS)) {
                FormAnalyticsService::trackView($this->formRecord);
            }
        } else {
            $this->formRecord = null;
            $this->formSchema = is_string($formSchema)
                ? json_decode($formSchema, true)
                : ($formSchema ?? []);
        }

        if ($initialData !== null) {
            $this->form->fill([self::CUSTOM_FIELDS_KEY => $initialData]);
        } else {
            $this->form->fill();
        }
    }

    public function hydrate(): void
    {
        // Reset adapter and experience on hydrate so they're recreated with fresh data
        $this->adapter = null;
        $this->experience = null;
    }

    protected function getAdapter(): FormSchemaAdapter
    {
        if (! $this->adapter instanceof FormSchemaAdapter) {
            $this->adapter = $this->formRecord instanceof Form
                ? FormSchemaAdapter::fromForm($this->formRecord)
                : FormSchemaAdapter::fromJson($this->formSchema ?? []);
        }

        return $this->adapter;
    }

    protected function getExperience(): FormExperienceData
    {
        if (! $this->experience instanceof FormExperienceData) {
            if ($this->formRecord instanceof Form) {
                $this->experience = $this->formRecord->settings->experience;
            } else {
                $settings = $this->getAdapter()->getMetadata()['settings'] ?? [];
                $experienceData = $settings['experience'] ?? [];

                $this->experience = is_array($experienceData) && $experienceData !== []
                    ? FormExperienceData::from($experienceData)
                    : FormExperienceData::createDefault();
            }
        }

        return $this->experience;
    }

    public function isStandalone(): bool
    {
        return ! $this->formRecord instanceof Form;
    }

    public function form(Schema $schema): Schema
    {
        if ($this->isWizardMode()) {
            return $schema
                ->components($this->buildWizardComponents())
                ->statePath('data');
        }

        return $schema
            ->components($this->buildSimpleFormComponents())
            ->statePath('data');
    }

    public function submit(): void
    {
        if ($this->formRecord instanceof Form) {
            if (! $this->formRecord->isAvailable()) {
                $this->sendSubmissionDeniedNotification(__('filaforms::public.messages.errors.form_unavailable'));

                return;
            }

            if ($this->formRecord->hasReachedSubmissionLimit(auth()->user())) {
                $this->sendSubmissionDeniedNotification(__('filaforms::public.messages.errors.submission_limit_reached'));

                return;
            }
        }

        if (app(CheckHoneypotAction::class)->execute($this->data)) {
            $this->handleBotSubmission();

            return;
        }

        $this->form->validate();

        $this->processSubmission();
    }

    private function sendSubmissionDeniedNotification(?string $message = null): void
    {
        Notification::make()
            ->danger()
            ->title($message ?? __('filaforms::public.messages.errors.submission_limit_reached'))
            ->persistent()
            ->send();

        $this->dispatch(self::SUBMISSION_EVENT, ['success' => false]);
    }

    private function handleBotSubmission(): void
    {
        $this->form->fill();
        $this->dispatch(self::SUBMISSION_EVENT, ['success' => false]);
    }

    private function processSubmission(): void
    {
        try {
            $state = $this->form->getState();

            if ($this->formRecord instanceof Form) {
                $submission = app(ProcessFormSubmissionAction::class)->execute(
                    $this->formRecord,
                    [self::CUSTOM_FIELDS_KEY => $state[self::CUSTOM_FIELDS_KEY] ?? []],
                    auth()->id()
                );

                if (Features::enabled(FilaFormsFeature::ANALYTICS)) {
                    FormAnalyticsService::trackSubmit($this->formRecord);
                }

                $postSubmissionFieldType = $this->getPostSubmissionFieldType();

                if ($postSubmissionFieldType instanceof FieldTypeData) {
                    $this->pendingPaymentSubmissionId = $submission->getKey();
                    $this->postSubmissionComponent = $postSubmissionFieldType->postSubmissionComponent;
                    $this->postSubmissionScripts = $postSubmissionFieldType->scripts;

                    return;
                }

                $redirectUrl = $this->resolveRedirectUrl();

                $this->dispatch(self::SUBMISSION_EVENT, [
                    'success' => true,
                    'redirect' => $redirectUrl,
                ]);
            } else {
                $metadata = $this->getAdapter()->getMetadata();

                $this->dispatch(self::SUBMISSION_EVENT, [
                    'success' => true,
                    'form_id' => $metadata['id'] ?? null,
                    'submitted_at' => now()->toIso8601String(),
                    'fields' => $state[self::CUSTOM_FIELDS_KEY] ?? $state,
                    'settings' => $metadata['settings'] ?? [],
                ]);
            }

            $this->form->fill();
        } catch (Exception $exception) {
            report($exception);
            $this->handleSubmissionError();
        }
    }

    private function handleSubmissionError(): void
    {
        Notification::make()
            ->danger()
            ->title(__('filaforms::public.messages.errors.submission_failed_title'))
            ->body(__('filaforms::public.messages.errors.submission_failed_body'))
            ->persistent()
            ->send();
        $this->dispatch(self::SUBMISSION_EVENT, ['success' => false]);
    }

    public function trackStart(): void
    {
        if ($this->formRecord instanceof Form && Features::enabled(FilaFormsFeature::ANALYTICS)) {
            FormAnalyticsService::trackStart($this->formRecord);
        }
    }

    public function getSubmitButtonText(): string
    {
        return $this->getExperience()->getSubmitButtonText();
    }

    public function getSuccessMessage(): string
    {
        return $this->getExperience()->getSuccessMessage();
    }

    public function getFormClosedMessage(): string
    {
        return $this->getExperience()->getFormClosedMessage();
    }

    public function getFormName(): ?string
    {
        if ($this->formRecord instanceof Form) {
            return $this->formRecord->name;
        }

        return $this->getAdapter()->getMetadata()['name'] ?? null;
    }

    public function getFormDescription(): ?string
    {
        if ($this->formRecord instanceof Form) {
            return $this->formRecord->description;
        }

        return $this->getAdapter()->getMetadata()['description'] ?? null;
    }

    public function allowsMultipleSubmissions(): bool
    {
        return ! $this->getExperience()->onePerPerson;
    }

    protected function getPostSubmissionFieldType(): ?FieldTypeData
    {
        if (! $this->formRecord instanceof Form) {
            return null;
        }

        $fieldTypeManager = app(FieldTypeManager::class);
        $formSchema = $this->getAdapter()->getSchema();

        foreach ($formSchema->getAllFields() as $field) {
            $fieldTypeData = $fieldTypeManager->get($field->type);

            if ($fieldTypeData?->postSubmissionComponent) {
                return $fieldTypeData;
            }
        }

        return null;
    }

    private function resolveRedirectUrl(): ?string
    {
        if (! $this->formRecord instanceof Form) {
            return null;
        }

        $experience = $this->formRecord->settings->experience;

        if ($experience->isCustomAction()) {
            $handler = FilaFormsPlugin::get()?->getPostSubmitActions()[$experience->postSubmitAction] ?? null;

            return $handler?->resolveRedirectUrl($experience);
        }

        return $experience->shouldRedirect() ? $experience->redirectUrl : null;
    }

    public function resetForm(): void
    {
        $this->form->fill();

        if ($this->formRecord instanceof Form) {
            $this->mount($this->formRecord);
        }
    }

    #[On('payment-completed')]
    public function onPaymentCompleted(string $submissionId): void
    {
        if ($this->pendingPaymentSubmissionId !== $submissionId) {
            return;
        }

        $this->pendingPaymentSubmissionId = null;
        $this->postSubmissionComponent = null;
        $this->postSubmissionScripts = [];

        $redirectUrl = $this->resolveRedirectUrl();

        $this->dispatch(self::SUBMISSION_EVENT, [
            'success' => true,
            'redirect' => $redirectUrl,
        ]);

        $this->form->fill();
    }

    protected function isWizardMode(): bool
    {
        return $this->getExperience()->isWizardMode();
    }

    protected function isSimpleMode(): bool
    {
        return ! $this->isWizardMode();
    }

    /** @return array<int, Hidden> */
    private function addSecurityFields(): array
    {
        $fields = [];

        $honeypotAction = app(CheckHoneypotAction::class);

        if ($honeypotAction->isEnabled()) {
            $fields[] = Hidden::make($honeypotAction->getFieldName())
                ->extraAttributes(['style' => 'display: none !important;', 'tabindex' => '-1'])
                ->disabled();
        }

        $fields[] = Hidden::make(self::TIMESTAMP_FIELD)
            ->default(time())
            ->disabled();

        return $fields;
    }

    /**
     * @return array<int, mixed>
     */
    protected function buildSimpleFormComponents(): array
    {
        $components = $this->addSecurityFields();
        $formSchema = $this->getAdapter()->getSchema();
        $allActiveFields = $formSchema->getAllFields()->toCollection()->filter(fn (mixed $f): bool => $f->active);

        foreach ($formSchema->getActiveSections() as $section) {
            $sectionComponents = [];

            foreach ($section->getActiveFields() as $field) {
                $fieldComponent = $this->buildFieldComponent($field, $allActiveFields);
                if ($fieldComponent instanceof Field) {
                    $sectionComponents[] = $fieldComponent;
                }
            }

            if ($sectionComponents !== []) {
                $components[] = match (Utils::getSectionType()) {
                    FormSectionType::FIELDSET => Fieldset::make($section->name)
                        ->schema($sectionComponents)
                        ->columns(12),
                    FormSectionType::HEADLESS => Grid::make(12)
                        ->schema($sectionComponents),
                    default => Section::make($section->name)
                        ->description($section->description)
                        ->schema($sectionComponents)
                        ->columns(12),
                };
            }
        }

        return $components;
    }

    /**
     * @return array<int, mixed>
     */
    protected function buildWizardComponents(): array
    {
        $formSchema = $this->getAdapter()->getSchema();
        $allActiveFields = $formSchema->getAllFields()->toCollection()->filter(fn (mixed $f): bool => $f->active);
        $steps = [];
        $isFirstStep = true;

        foreach ($formSchema->getActiveSections() as $section) {
            $stepComponents = [];

            if ($isFirstStep) {
                $stepComponents = $this->addSecurityFields();
                $isFirstStep = false;
            }

            foreach ($section->getActiveFields() as $field) {
                $fieldComponent = $this->buildFieldComponent($field, $allActiveFields);
                if ($fieldComponent instanceof Field) {
                    $stepComponents[] = $fieldComponent;
                }
            }

            if ($stepComponents !== []) {
                $step = Step::make($section->name)
                    ->schema($stepComponents)
                    ->columns(12);

                if ($section->description) {
                    $step->description($section->description);
                }

                $steps[] = $step;
            }
        }

        return [
            Wizard::make($steps)
                ->submitAction($this->buildWizardSubmitAction())
                ->skippable($this->allowStepNavigation()),
        ];
    }

    protected function allowStepNavigation(): bool
    {
        return $this->getExperience()->allowStepNavigation;
    }

    protected function buildWizardSubmitAction(): HtmlString
    {
        return new HtmlString(Blade::render(<<<'BLADE'
            <x-filament::button
                type="submit"
                size="lg"
                wire:target="submit"
                class="w-full sm:w-auto"
            >
                {{ $submitText }}
            </x-filament::button>
BLADE, ['submitText' => $this->getSubmitButtonText()]));
    }

    /**
     * @param  Collection<int, FormFieldData>  $allActiveFields
     */
    protected function buildFieldComponent(FormFieldData $field, Collection $allActiveFields): ?Field
    {
        /** @var ComponentFactory $componentFactory */
        $componentFactory = app(ComponentFactory::class);

        return $componentFactory->createFormComponent($field, $this->formRecord, $allActiveFields);
    }

    public function render(): View
    {
        return view('filaforms::livewire.form-renderer');
    }
}
