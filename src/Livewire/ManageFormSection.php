<?php

declare(strict_types=1);

namespace FilaForms\Core\Livewire;

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Enums\FormFieldWidth;
use FilaForms\Core\Filament\Schemas\FieldForm;
use FilaForms\Core\Filament\Schemas\SectionForm;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Services\FieldTypeManager;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Support\FormSchemaAdapter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use ValueError;

/**
 * Manages a single form section and ALL its fields.
 * Fields are rendered as Blade components, not Livewire components.
 */
class ManageFormSection extends Component implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    public ?Form $form = null;

    /** @var array<string, mixed>|null */
    public ?array $formSchema = null;

    /** @var array<string, mixed> */
    public array $section;

    /**
     * Currently editing field ID (for action modals).
     */
    public ?string $activeFieldId = null;

    private ?FormSchemaAdapter $adapter = null;

    public function hydrate(): void
    {
        $this->adapter = null;
    }

    protected function getAdapter(): FormSchemaAdapter
    {
        if (! $this->adapter instanceof FormSchemaAdapter) {
            if ($this->isStandalone()) {
                $this->adapter = FormSchemaAdapter::fromJson($this->formSchema ?? []);
            } else {
                /** @var Form $form */
                $form = $this->form;
                $this->adapter = FormSchemaAdapter::fromForm($form);
            }
        }

        return $this->adapter;
    }

    public function isStandalone(): bool
    {
        return ! $this->form instanceof Form || ! $this->form->exists;
    }

    /**
     * @param  array<string, mixed>  $mutation
     */
    protected function dispatchMutation(array $mutation): void
    {
        if ($this->isStandalone()) {
            $this->dispatch('schema-mutation', mutation: $mutation)->to(FormBuilder::class);
        }
    }

    #[Computed]
    public function sectionData(): ?FormSectionData
    {
        $schema = $this->getAdapter()->getSchema();

        return $schema->sections->toCollection()->first(
            fn (FormSectionData $section): bool => $section->id === $this->section['id']
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    #[Computed]
    public function fields(): array
    {
        $sectionData = $this->sectionData();

        if (! $sectionData instanceof FormSectionData) {
            return [];
        }

        return $sectionData->fields->toCollection()->map(function (FormFieldData $field): array {
            return [
                'id' => $field->id,
                'code' => $field->code,
                'label' => $field->label,
                'type' => $field->type,
                'required' => $field->isRequired(),
                'active' => $field->active,
                'width' => $field->width,
            ];
        })->toArray();
    }

    /**
     * Check if width control feature is enabled.
     */
    public function showWidthControl(): bool
    {
        return Features::enabled(FilaFormsFeature::FIELD_UI_WIDTH_CONTROL);
    }

    /** @return array<int, string> */
    public function getExistingFieldTypes(): array
    {
        $types = [];

        foreach ($this->getAdapter()->getSchema()->sections as $section) {
            foreach ($section->fields->toCollection() as $field) {
                $types[] = $field->type;
            }
        }

        return array_unique($types);
    }

    // ==========================================
    // SECTION ACTIONS
    // ==========================================

    public function actions(): ActionGroup
    {
        return ActionGroup::make([
            $this->editAction(),
            $this->activateAction(),
            $this->deactivateAction(),
            $this->deleteAction(),
        ])->dropdownPlacement('bottom-end');
    }

    public function editAction(): Action
    {
        return Action::make('edit')
            ->icon('heroicon-o-pencil')
            ->schema(SectionForm::schema())
            ->fillForm(function (): array {
                $sectionData = $this->sectionData();

                if (! $sectionData instanceof FormSectionData) {
                    return [];
                }

                return [
                    'name' => $sectionData->name,
                    'description' => $sectionData->description,
                    'settings' => $sectionData->settings,
                ];
            })
            ->action(function (array $data): void {
                if ($this->isStandalone()) {
                    $this->dispatchMutation([
                        'type' => 'update-section',
                        'sectionId' => $this->section['id'],
                        'data' => $data,
                    ]);

                    return;
                }

                $this->getAdapter()->updateSection($this->section['id'], $data);
                $this->dispatchUpdates('section-updated');
            })
            ->modalWidth(Width::Large);
    }

    public function activateAction(): Action
    {
        return Action::make('activate')
            ->icon('heroicon-o-archive-box')
            ->color('success')
            ->visible(fn (): bool => $this->sectionData() instanceof FormSectionData && ! $this->sectionData()->active)
            ->action(function (): void {
                if ($this->isStandalone()) {
                    $this->dispatchMutation([
                        'type' => 'toggle-section-active',
                        'sectionId' => $this->section['id'],
                        'active' => true,
                    ]);

                    return;
                }

                $this->getAdapter()->toggleSectionActive($this->section['id'], true);
                $this->section['active'] = true;
                $this->dispatchUpdates('section-updated');
            });
    }

    public function deactivateAction(): Action
    {
        return Action::make('deactivate')
            ->icon('heroicon-o-archive-box-x-mark')
            ->color('warning')
            ->visible(fn (): bool => $this->sectionData() instanceof FormSectionData && $this->sectionData()->active)
            ->action(function (): void {
                if ($this->isStandalone()) {
                    $this->dispatchMutation([
                        'type' => 'toggle-section-active',
                        'sectionId' => $this->section['id'],
                        'active' => false,
                    ]);

                    return;
                }

                $this->getAdapter()->toggleSectionActive($this->section['id'], false);
                $this->section['active'] = false;
                $this->dispatchUpdates('section-updated');
            });
    }

    public function deleteAction(): Action
    {
        $submissionCount = $this->form?->submissions()->count() ?? 0;
        $sectionData = $this->sectionData();
        $fieldCount = $sectionData instanceof FormSectionData ? $sectionData->fields->count() : 0;

        return Action::make('delete')
            ->requiresConfirmation()
            ->modalHeading(__('filaforms::admin.sections.delete_section'))
            ->modalDescription(function () use ($submissionCount, $fieldCount): string {
                $message = __('filaforms::admin.sections.delete_section_confirmation');

                if ($fieldCount > 0) {
                    if ($submissionCount > 0) {
                        $message .= ' '.trans_choice(
                            'filaforms::admin.sections.delete_section_field_warning',
                            $fieldCount,
                            ['count' => $fieldCount, 'submissions' => $submissionCount]
                        );
                    } else {
                        $message .= ' '.trans_choice(
                            'filaforms::admin.sections.delete_section_field_only',
                            $fieldCount,
                            ['count' => $fieldCount]
                        );
                    }
                }

                return $message.' '.__('filaforms::admin.sections.delete_section_cannot_undo');
            })
            ->modalSubmitActionLabel(__('filaforms::admin.fields.delete_field.submit_button'))
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->visible(fn (): bool => $this->sectionData() instanceof FormSectionData && ! $this->sectionData()->active)
            ->action(function (): void {
                if ($this->isStandalone()) {
                    $this->dispatchMutation([
                        'type' => 'delete-section',
                        'sectionId' => $this->section['id'],
                    ]);

                    return;
                }

                $this->getAdapter()->deleteSection($this->section['id']);
                $this->dispatch('section-deleted');
                $this->dispatch('form-updated', formData: $this->getAdapter()->toArray());
            });
    }

    public function createFieldAction(): Action
    {
        return Action::make('createField')
            ->label(__('filaforms::admin.fields.add_field'))
            ->icon('heroicon-s-plus')
            ->color('primary')
            ->button()
            ->size(Size::ExtraSmall)
            ->fillForm(function (): array {
                $fieldTypeManager = app(FieldTypeManager::class);
                $fieldTypes = $fieldTypeManager->all();
                $firstType = $fieldTypes->first();

                return FormFieldData::empty([
                    'type' => $firstType ? $firstType->key : 'text',
                ]);
            })
            ->schema(FieldForm::schema())
            ->before(function (array $data, Action $action): void {
                $fieldType = $data['type'] ?? null;

                if (! $fieldType) {
                    return;
                }

                if ($this->isExclusiveGroupConflict($fieldType)) {
                    $this->notifyExclusiveGroupLimit();
                    $action->halt();
                }
            })
            ->action(function (array $data): void {
                if ($this->isStandalone()) {
                    $this->dispatchMutation([
                        'type' => 'add-field',
                        'sectionId' => $this->section['id'],
                        'data' => $data,
                    ]);

                    return;
                }

                $this->getAdapter()->addField($this->section['id'], $data);
                $this->dispatchUpdates('field-updated');
            })
            ->modalWidth(Width::ThreeExtraLarge)
            ->slideOver();
    }

    // ==========================================
    // FIELD ACTIONS (called from Blade component)
    // ==========================================

    /**
     * Mount a field action modal (edit/delete).
     */
    public function mountFieldAction(string $sectionId, string $fieldId, string $actionName): void
    {
        $this->activeFieldId = $fieldId;

        match ($actionName) {
            'edit' => $this->mountAction('editField'),
            'delete' => $this->mountAction('deleteField'),
            default => null,
        };
    }

    public function editFieldAction(): Action
    {
        return Action::make('editField')
            ->icon('heroicon-o-pencil')
            ->modalWidth(Width::ThreeExtraLarge)
            ->schema(FieldForm::schema())
            ->fillForm(function (): array {
                $fieldData = $this->getFieldData($this->activeFieldId);

                return $fieldData?->toArray() ?? [];
            })
            ->action(function (array $data): void {
                if ($this->activeFieldId === null) {
                    return;
                }

                if ($this->isStandalone()) {
                    $this->dispatchMutation([
                        'type' => 'update-field',
                        'sectionId' => $this->section['id'],
                        'fieldId' => $this->activeFieldId,
                        'data' => $data,
                    ]);

                    return;
                }

                $this->getAdapter()->updateField($this->section['id'], $this->activeFieldId, $data);
                $this->dispatchUpdates('field-updated');
            })
            ->slideOver();
    }

    /**
     * Returns labels of sibling fields whose visibility conditions reference
     * the field currently queued for deletion. Used to warn the admin that
     * deletion will leave dangling visibility references behind. Exposed as
     * public so the delete-warning regression test can exercise it without
     * depending on Filament's modal rendering pipeline.
     *
     * @return array<int, string>
     */
    public function findFieldsReferencingActive(): array
    {
        if ($this->activeFieldId === null) {
            return [];
        }

        $schema = $this->getAdapter()->getSchema();

        // The active field is tracked by id, but visibility conditions reference
        // the target field's *code*. Resolve id -> code so the comparison is
        // sound even when id and code diverge (e.g., imported templates).
        $activeField = null;

        foreach ($schema->sections as $section) {
            foreach ($section->fields as $field) {
                if ($field->id === $this->activeFieldId) {
                    $activeField = $field;

                    break 2;
                }
            }
        }

        if ($activeField === null) {
            return [];
        }

        $targetCode = $activeField->code;
        $referencingLabels = [];

        foreach ($schema->sections as $section) {
            foreach ($section->fields as $field) {
                if ($field->id === $this->activeFieldId) {
                    continue;
                }

                $conditions = $field->visibility?->conditions;

                if ($conditions === null) {
                    continue;
                }

                foreach ($conditions as $condition) {
                    if ($condition->field_code === $targetCode) {
                        $referencingLabels[] = $field->label;

                        continue 2;
                    }
                }
            }
        }

        return $referencingLabels;
    }

    public function deleteFieldAction(): Action
    {
        $submissionCount = $this->form?->submissions()->count() ?? 0;

        return Action::make('deleteField')
            ->requiresConfirmation()
            ->modalHeading(__('filaforms::admin.fields.delete_field.heading'))
            ->modalDescription(function () use ($submissionCount): string {
                $base = $submissionCount > 0
                    ? sprintf(__('filaforms::admin.fields.delete_field.confirm_with_submissions'), $submissionCount)
                    : __('filaforms::admin.fields.delete_field.confirm_no_submissions');

                $dependents = $this->findFieldsReferencingActive();

                if ($dependents === []) {
                    return $base;
                }

                return $base.' '.sprintf(
                    __('filaforms::admin.fields.delete_field.referenced_by_warning'),
                    implode(', ', $dependents),
                );
            })
            ->modalSubmitActionLabel(__('filaforms::admin.fields.delete_field.submit_button'))
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->action(function (): void {
                if ($this->activeFieldId === null) {
                    return;
                }

                if ($this->isStandalone()) {
                    $this->dispatchMutation([
                        'type' => 'delete-field',
                        'sectionId' => $this->section['id'],
                        'fieldId' => $this->activeFieldId,
                    ]);

                    return;
                }

                $this->getAdapter()->deleteField($this->section['id'], $this->activeFieldId);
                $this->dispatchUpdates('field-deleted');

                Notification::make()
                    ->title(__('filaforms::admin.messages.field_deleted'))
                    ->success()
                    ->send();
            });
    }

    // ==========================================
    // FIELD OPERATIONS (called from Blade via Alpine)
    // ==========================================

    /**
     * Update field inline (label + required).
     */
    public function updateFieldInline(string $sectionId, string $fieldId, string $label, bool $required): void
    {
        $fieldData = $this->getFieldData($fieldId);

        if (! $fieldData instanceof FormFieldData) {
            return;
        }

        $trimmedLabel = trim($label);

        if (blank($trimmedLabel) || strlen($trimmedLabel) > 255) {
            return;
        }

        /** @var Collection<int, ValidationRuleData> $rulesCollection */
        $rulesCollection = $fieldData->validationRules->toCollection();
        $validationRules = $this->updateRequiredRule($rulesCollection, $required);

        $updateData = [
            'label' => $trimmedLabel,
            'validationRules' => $this->formatValidationRulesForUpdate($validationRules),
        ];

        if ($this->isStandalone()) {
            $this->dispatchMutation([
                'type' => 'update-field',
                'sectionId' => $sectionId,
                'fieldId' => $fieldId,
                'data' => $updateData,
            ]);

            return;
        }

        $this->getAdapter()->updateField($sectionId, $fieldId, $updateData);
        $this->dispatchUpdates('field-updated');
    }

    /**
     * Update field width (renderless - Alpine handles UI).
     */
    #[Renderless]
    public function updateFieldWidth(string $sectionId, string $fieldId, int $width): void
    {
        if (Features::disabled(FilaFormsFeature::FIELD_UI_WIDTH_CONTROL)) {
            return;
        }

        try {
            $formFieldWidth = FormFieldWidth::from((string) $width);
        } catch (ValueError) {
            return;
        }

        $updateData = ['width' => $formFieldWidth->value];

        if ($this->isStandalone()) {
            $this->dispatchMutation([
                'type' => 'update-field',
                'sectionId' => $sectionId,
                'fieldId' => $fieldId,
                'data' => $updateData,
            ]);

            return;
        }

        $this->getAdapter()->updateField($sectionId, $fieldId, $updateData);

        // Only dispatch form-updated for preview sync, skip component re-render
        $this->dispatch('form-updated', formData: $this->getAdapter()->toArray());
    }

    /**
     * Toggle field active state.
     */
    public function toggleFieldActive(string $sectionId, string $fieldId, bool $active): void
    {
        if ($this->isStandalone()) {
            $this->dispatchMutation([
                'type' => 'toggle-field-active',
                'sectionId' => $sectionId,
                'fieldId' => $fieldId,
                'active' => $active,
            ]);

            return;
        }

        $this->getAdapter()->toggleFieldActive($sectionId, $fieldId, $active);
        $this->dispatchUpdates('field-updated');
    }

    /**
     * Duplicate a field.
     */
    public function duplicateField(string $sectionId, string $fieldId): void
    {
        $fieldData = $this->getFieldData($fieldId);

        if (! $fieldData instanceof FormFieldData) {
            return;
        }

        if ($this->isExclusiveGroupConflict($fieldData->type)) {
            $this->notifyExclusiveGroupLimit();

            return;
        }

        $newFieldData = $fieldData->toArray();
        $newFieldData['label'] = $fieldData->label.__('filaforms::admin.sections.copy_suffix');
        $newFieldData['code'] = $fieldData->code.'_copy_'.time();
        unset($newFieldData['id']);

        if ($this->isStandalone()) {
            $this->dispatchMutation([
                'type' => 'add-field',
                'sectionId' => $sectionId,
                'data' => $newFieldData,
            ]);

            return;
        }

        $this->getAdapter()->addField($sectionId, $newFieldData);
        $this->dispatchUpdates('field-updated');

        Notification::make()
            ->title(__('filaforms::admin.notifications.field_duplicated'))
            ->success()
            ->send();
    }

    /**
     * Reorder fields within section.
     *
     * @param  array<int, string>  $fields
     */
    public function updateFieldsOrder(string $sectionId, array $fields): void
    {
        if ($this->isStandalone()) {
            $this->dispatchMutation([
                'type' => 'reorder-fields',
                'sectionId' => $sectionId,
                'codes' => $fields,
            ]);

            return;
        }

        $this->getAdapter()->reorderFields($sectionId, $fields);
        $this->dispatchUpdates('field-updated');
    }

    /**
     * Move field to another section.
     */
    public function moveFieldToSection(string $fieldId, string $fromSectionId, string $toSectionId, int $newPosition): void
    {
        if ($this->isStandalone()) {
            $this->dispatchMutation([
                'type' => 'move-field',
                'fieldId' => $fieldId,
                'fromSectionId' => $fromSectionId,
                'toSectionId' => $toSectionId,
                'newPosition' => $newPosition,
            ]);

            return;
        }

        $this->getAdapter()->moveField($fieldId, $fromSectionId, $toSectionId, $newPosition);
        $this->dispatch('refresh-all-sections');
        $this->dispatch('form-updated', formData: $this->getAdapter()->toArray());
    }

    // ==========================================
    // EVENT HANDLERS
    // ==========================================

    #[On('field-deleted')]
    #[On('field-updated')]
    #[On('refresh-all-sections')]
    public function refreshFields(): void
    {
        $this->refreshComponentData();
    }

    // ==========================================
    // HELPERS
    // ==========================================

    protected function getFieldData(?string $fieldId): ?FormFieldData
    {
        if ($fieldId === null) {
            return null;
        }

        $sectionData = $this->sectionData();

        if (! $sectionData instanceof FormSectionData) {
            return null;
        }

        return $sectionData->fields
            ->toCollection()
            ->firstWhere('id', $fieldId);
    }

    /**
     * @param  Collection<int, ValidationRuleData>  $validationRules
     * @return Collection<int, ValidationRuleData>
     */
    private function updateRequiredRule(Collection $validationRules, bool $required): Collection
    {
        $hasRequiredRule = $validationRules->contains(fn (ValidationRuleData $rule): bool => $rule->name === 'required');

        if ($required && ! $hasRequiredRule) {
            $validationRules->push(new ValidationRuleData(name: 'required', parameters: []));
        } elseif (! $required && $hasRequiredRule) {
            $validationRules = $validationRules
                ->reject(fn (ValidationRuleData $rule): bool => $rule->name === 'required')
                ->values();
        }

        return $validationRules;
    }

    /**
     * @param  Collection<int, ValidationRuleData>  $validationRules
     * @return array<int, array<string, mixed>>
     */
    private function formatValidationRulesForUpdate(Collection $validationRules): array
    {
        return $validationRules
            ->map(fn (ValidationRuleData $rule): array => [
                'name' => $rule->name,
                'parameters' => $rule->parameters,
            ])
            ->values()
            ->toArray();
    }

    private function isExclusiveGroupConflict(string $type): bool
    {
        return in_array(
            $type,
            app(FieldTypeManager::class)->getBlockedByExclusiveGroups($this->getExistingFieldTypes()),
            true
        );
    }

    private function notifyExclusiveGroupLimit(): void
    {
        Notification::make()
            ->title(__('filaforms::admin.notifications.exclusive_group_limit'))
            ->danger()
            ->send();
    }

    protected function refreshComponentData(): void
    {
        if ($this->form instanceof Form) {
            $this->form = $this->form->fresh();
            $this->adapter = null;
        }

        unset($this->sectionData);
        unset($this->fields);
    }

    protected function dispatchUpdates(string $event): void
    {
        $this->refreshComponentData();
        $this->dispatch($event);
        $this->dispatch('form-updated', formData: $this->getAdapter()->toArray());
    }

    public function render(): View
    {
        return view('filaforms::livewire.manage-form-section');
    }
}
