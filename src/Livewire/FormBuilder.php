<?php

declare(strict_types=1);

namespace FilaForms\Core\Livewire;

use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Filament\Schemas\SectionForm;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\FormSchemaAdapter;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class FormBuilder extends Component implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    /**
     * Form model for database-backed mode.
     */
    public ?Form $formRecord = null;

    /**
     * Form schema for standalone mode (no database).
     *
     * @var array<string, mixed>|null
     */
    public ?array $formSchema = null;

    public bool $showLivePreview = true;

    /**
     * Schema version counter for cache-busting child components.
     * Incremented whenever the schema changes in standalone mode.
     */
    public int $schemaVersion = 0;

    private ?FormSchemaAdapter $adapter = null;

    /**
     * @param  array<string, mixed>|null  $formSchema
     */
    public function mount(?Form $form = null, ?array $formSchema = null): void
    {
        if ($form instanceof Form) {
            $this->formRecord = $form;
        } else {
            $this->formSchema = $formSchema ?? ['schema' => ['sections' => []]];
        }

        // Dispatch initial form-updated event so preview can sync
        // Use queueing to ensure child components are mounted first
        $this->dispatch('form-updated', formData: $this->getAdapter()->toArray());
    }

    public function hydrate(): void
    {
        // Reset adapter on hydrate so it's recreated with fresh data
        $this->adapter = null;
    }

    public function dehydrate(): void
    {
        // Keep formSchema in sync for standalone mode
        if ($this->isStandalone()) {
            $this->syncFormSchemaFromAdapter();
        }
    }

    /**
     * Sync formSchema from the current adapter state.
     */
    protected function syncFormSchemaFromAdapter(): void
    {
        if ($this->adapter instanceof FormSchemaAdapter) {
            $this->formSchema = $this->adapter->toArray();
        }
    }

    /**
     * Get the adapter instance, creating it if necessary.
     */
    public function getAdapter(): FormSchemaAdapter
    {
        if (! $this->adapter instanceof FormSchemaAdapter) {
            if ($this->isStandalone()) {
                $this->adapter = FormSchemaAdapter::fromJson($this->formSchema ?? []);
            } else {
                /** @var Form $formRecord */
                $formRecord = $this->formRecord;
                $this->adapter = FormSchemaAdapter::fromForm($formRecord);
            }
        }

        return $this->adapter;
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
     * Get sections for the view.
     * Not using #[Computed] to avoid caching issues with Filament actions.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSectionsProperty(): array
    {
        $schema = $this->getAdapter()->getSchema();

        return $schema->sections->toCollection()->map(function (FormSectionData $section, int $index): array {
            return [
                'index' => $index,
                'id' => $section->id,
                'code' => $section->code,
                'name' => $section->name,
                'description' => $section->description,
                'active' => $section->active,
                'fields_count' => $section->fields->toCollection()->count(),
            ];
        })->toArray();
    }

    public function createSectionAction(): Action
    {
        return Action::make('createSection')
            ->label(__('filaforms::admin.sections.add_section'))
            ->icon('heroicon-o-plus')
            ->size(Size::Small)
            ->color('gray')
            ->extraAttributes([
                'class' => 'fi-btn-outlined border-dashed hover:border-solid transition-all duration-200',
            ])
            ->schema(SectionForm::schema())
            ->action(function (array $data): void {
                $this->getAdapter()->addSection($data);
                $this->syncAndRefresh();

                Notification::make()
                    ->title(__('filaforms::admin.sections.section_added'))
                    ->body(__('filaforms::admin.messages.section_added'))
                    ->success()
                    ->send();
            })
            ->modalWidth(Width::Large);
    }

    /**
     * @param  array<int, string>  $sections
     */
    public function updateSectionsOrder(array $sections): void
    {
        $this->getAdapter()->reorderSections($sections);
        $this->syncAndRefresh();
    }

    /**
     * Sync state and emit form update event.
     * This method ensures formSchema is updated BEFORE dispatching the event.
     */
    protected function syncAndRefresh(): void
    {
        // First, sync the formSchema from the adapter (for standalone mode)
        $this->syncFormSchemaFromAdapter();

        // Increment schema version to force child component re-renders
        if ($this->isStandalone()) {
            $this->schemaVersion++;
        }

        // Emit the update event with the current adapter state
        $this->dispatch('form-updated', formData: $this->getAdapter()->toArray());
    }

    /**
     * Handle schema mutation requests from child components (standalone mode only).
     *
     * @param  array<string, mixed>  $mutation
     */
    #[On('schema-mutation')]
    public function handleSchemaMutation(array $mutation): void
    {
        if (! $this->isStandalone()) {
            return;
        }

        $adapter = $this->getAdapter();
        $type = $mutation['type'] ?? '';

        match ($type) {
            'add-field' => $adapter->addField($mutation['sectionId'], $mutation['data']),
            'update-field' => $adapter->updateField($mutation['sectionId'], $mutation['fieldId'], $mutation['data']),
            'delete-field' => $adapter->deleteField($mutation['sectionId'], $mutation['fieldId']),
            'toggle-field-active' => $adapter->toggleFieldActive($mutation['sectionId'], $mutation['fieldId'], $mutation['active']),
            'reorder-fields' => $adapter->reorderFields($mutation['sectionId'], $mutation['codes']),
            'move-field' => $adapter->moveField($mutation['fieldId'], $mutation['fromSectionId'], $mutation['toSectionId'], $mutation['newPosition']),
            'update-section' => $adapter->updateSection($mutation['sectionId'], $mutation['data']),
            'delete-section' => $adapter->deleteSection($mutation['sectionId']),
            'toggle-section-active' => $adapter->toggleSectionActive($mutation['sectionId'], $mutation['active']),
            default => null,
        };

        $this->syncAndRefresh();
    }

    #[On('section-deleted')]
    #[On('section-updated')]
    #[On('field-deleted')]
    #[On('field-updated')]
    public function refreshSections(): void
    {
        if ($this->formRecord instanceof Form) {
            $this->formRecord = $this->formRecord->fresh();
            // Reset adapter so it's recreated with fresh data from DB
            $this->adapter = null;
        }

        // For standalone mode, adapter already has current state - no need to reset
    }

    /**
     * Get the form record or null for standalone mode.
     */
    public function getFormRecord(): ?Form
    {
        return $this->formRecord;
    }

    /**
     * Get the current form schema array.
     *
     * @return array<string, mixed>
     */
    public function getFormSchemaArray(): array
    {
        return $this->getAdapter()->toArray();
    }

    public function render(): View
    {
        return view('filaforms::livewire.form-builder');
    }
}
