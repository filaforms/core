<?php

declare(strict_types=1);

namespace FilaForms\Core\Livewire;

use FilaForms\Core\Data\Experience\FormExperienceData;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Enums\FormSectionType;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Services\ComponentFactory;
use FilaForms\Core\Support\Utils;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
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
use Livewire\Attributes\On;
use Livewire\Component as LivewireComponent;

class LiveFormPreview extends LivewireComponent implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public ?Form $formRecord = null;

    /**
     * Form schema for standalone mode (no database).
     *
     * @var array<string, mixed>|null
     */
    public ?array $formSchema = null;

    public ?array $data = [];

    /**
     * @param  array<string, mixed>|null  $formSchema
     */
    public function mount(?Form $formRecord = null, ?array $formSchema = null): void
    {
        $this->formRecord = $formRecord;
        $this->formSchema = $formSchema;

        $this->getSchema('form')->fill();
    }

    /**
     * Check if running in standalone mode (no Form model).
     */
    public function isStandalone(): bool
    {
        // Check both that formRecord is a Form instance AND that it exists in DB
        // Livewire may create empty model instances during hydration
        return ! $this->formRecord instanceof Form || ! $this->formRecord->exists;
    }

    /**
     * Get the form schema data object for standalone mode.
     */
    protected function getStandaloneSchema(): FormSchemaData
    {
        $schemaArray = $this->formSchema['schema'] ?? [];

        return FormSchemaData::from($schemaArray);
    }

    protected function getExperience(): FormExperienceData
    {
        if (! $this->isStandalone()) {
            return $this->formRecord->settings->experience;
        }

        if (! is_array($this->formSchema)) {
            return FormExperienceData::createDefault();
        }

        $experienceData = $this->formSchema['settings']['experience'] ?? [];

        return is_array($experienceData) && $experienceData !== []
            ? FormExperienceData::from($experienceData)
            : FormExperienceData::createDefault();
    }

    public function form(Schema $schema): Schema
    {
        if (! $this->isStandalone() || is_array($this->formSchema)) {
            if ($this->getExperience()->isWizardMode()) {
                return $schema
                    ->components($this->buildWizardComponents())
                    ->statePath('data');
            }

            return $schema
                ->components($this->isStandalone() ? $this->buildStandaloneFormComponents() : $this->buildSimpleFormComponents())
                ->statePath('data');
        }

        return $schema->components([])->statePath('data');
    }

    #[On('refresh-preview')]
    public function refreshPreview(?array $formData = null): void
    {
        // Handle standalone mode - update formSchema from event data
        if ($this->isStandalone() && is_array($formData)) {
            $this->formSchema = $formData;
            $this->data = [];
            $this->getSchema('form')->fill();

            return;
        }

        // Handle database-backed mode
        if ($this->formRecord instanceof Form) {
            $freshRecord = $this->formRecord->fresh();
            if ($freshRecord instanceof Form) {
                $this->formRecord = $freshRecord;
            }

            $this->data = [];
            $this->getSchema('form')->fill();
        }
    }

    /**
     * Build form components for standalone mode (JSON-based schema).
     *
     * @return array<int, mixed>
     */
    protected function buildStandaloneFormComponents(): array
    {
        if (! is_array($this->formSchema)) {
            return [];
        }

        $formSchemaData = $this->getStandaloneSchema();

        return $this->buildFormComponentsFromSchema($formSchemaData);
    }

    /**
     * @return array<int, mixed>
     */
    protected function buildSimpleFormComponents(): array
    {
        if (! $this->formRecord instanceof Form) {
            return [];
        }

        return $this->buildFormComponentsFromSchema($this->formRecord->getFormSchema());
    }

    /**
     * Build form components from a schema data object.
     *
     * @return array<int, mixed>
     */
    protected function buildFormComponentsFromSchema(FormSchemaData $formSchema): array
    {
        $components = [];

        // Add form start time for consistency with public form
        $components[] = Hidden::make('_form_start_time')
            ->default(time())
            ->disabled();

        // Build sections and fields
        foreach ($formSchema->getActiveSections() as $section) {
            $sectionComponent = $this->buildSectionComponent($section, $formSchema);
            if ($sectionComponent !== null) {
                $components[] = $sectionComponent;
            }
        }

        // If no components (other than hidden field), show empty state
        if (count($components) === 1) {
            $components[] = Section::make(__('filaforms::admin.preview.title'))
                ->description(__('filaforms::admin.preview.empty_state'))
                ->schema([
                    Grid::make(1)
                        ->schema([]),
                ])
                ->columns(1);
        }

        return $components;
    }

    /**
     * Build a section component with its fields.
     */
    protected function buildSectionComponent(FormSectionData $section, FormSchemaData $formSchema): Section|Fieldset|Grid|null
    {
        $allActiveFields = $this->getActiveFields($formSchema);
        $sectionComponents = [];

        foreach ($section->getActiveFields() as $field) {
            $fieldComponent = $this->buildFieldComponent($field, $allActiveFields);
            if ($fieldComponent instanceof Field) {
                $sectionComponents[] = $fieldComponent;
            }
        }

        if ($sectionComponents === []) {
            return null;
        }

        return match (Utils::getSectionType()) {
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

    /**
     * @return array<int, mixed>
     */
    protected function buildWizardComponents(): array
    {
        $formSchema = $this->isStandalone()
            ? $this->getStandaloneSchema()
            : $this->formRecord->getFormSchema();

        $allActiveFields = $this->getActiveFields($formSchema);
        $steps = [];
        $isFirstStep = true;

        foreach ($formSchema->getActiveSections() as $section) {
            $stepComponents = [];

            if ($isFirstStep) {
                $stepComponents[] = Hidden::make('_form_start_time')
                    ->default(time())
                    ->disabled();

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

        if ($steps === []) {
            $steps[] = Step::make(__('filaforms::admin.preview.title'))
                ->description(__('filaforms::admin.preview.empty_state'))
                ->schema([])
                ->columns(1);
        }

        return [
            Wizard::make($steps)
                ->skippable($this->getExperience()->allowStepNavigation),
        ];
    }

    /**
     * Build a field component from field data and all active fields for conditional visibility.
     */
    protected function buildFieldComponent(FormFieldData $field, Collection $allActiveFields): ?Field
    {
        /** @var ComponentFactory $componentFactory */
        $componentFactory = app(ComponentFactory::class);

        return $componentFactory->createFormComponent($field, $this->formRecord, $allActiveFields);
    }

    /**
     * Get all active fields from a schema.
     *
     * @return Collection<int, FormFieldData>
     */
    protected function getActiveFields(FormSchemaData $formSchema): Collection
    {
        return $formSchema->getAllFields()
            ->toCollection()
            ->filter(fn (mixed $f): bool => $f->active);
    }

    public function getPreviewModeText(): string
    {
        return $this->getExperience()->isWizardMode()
            ? __('filaforms::admin.preview.wizard_title')
            : __('filaforms::admin.preview.form_title');
    }

    public function render(): View
    {
        return view('filaforms::livewire.live-form-preview');
    }
}
