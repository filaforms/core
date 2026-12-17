<?php

declare(strict_types=1);

namespace FilaForms\Core\Support;

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Models\Form;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Spatie\LaravelData\DataCollection;
use Throwable;

/**
 * Unified interface for working with form schemas from either Form model or raw JSON/array.
 *
 * When a Form model is provided, schema changes are persisted to the database.
 * When only JSON/array is provided, changes are kept in-memory (caller handles storage).
 */
class FormSchemaAdapter
{
    private FormSchemaData $schema;

    private ?Form $form = null;

    /** @var array<string, mixed> */
    private array $formMetadata = [];

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        FormSchemaData|array|string $source,
        ?Form $form = null,
        array $metadata = []
    ) {
        $this->form = $form;
        $this->formMetadata = $metadata;
        $this->schema = match (true) {
            $source instanceof FormSchemaData => $source,
            is_string($source) => FormSchemaData::from(json_decode($source, true) ?: []),
            is_array($source) => FormSchemaData::from($source),
        };
    }

    public static function fromForm(Form $form): self
    {
        return new self(
            $form->getFormSchema(),
            $form,
            [
                'id' => $form->id,
                'name' => $form->name,
                'slug' => $form->slug ?? null,
                'description' => $form->description ?? null,
                'settings' => $form->settings->toArray(),
            ]
        );
    }

    /**
     * @param  array<string, mixed>|string  $json
     */
    public static function fromJson(array|string $json): self
    {
        $data = is_string($json) ? json_decode($json, true) : $json;

        if (! is_array($data)) {
            $data = [];
        }

        $schema = $data['schema'] ?? $data;
        $metadata = [
            'id' => $data['id'] ?? null,
            'name' => $data['name'] ?? null,
            'slug' => $data['slug'] ?? null,
            'description' => $data['description'] ?? null,
            'settings' => $data['settings'] ?? [],
        ];

        return new self($schema, null, $metadata);
    }

    public static function empty(): self
    {
        return new self(FormSchemaData::createEmpty());
    }

    public function getSchema(): FormSchemaData
    {
        return $this->schema;
    }

    public function hasForm(): bool
    {
        return $this->form instanceof Form;
    }

    public function getForm(): ?Form
    {
        return $this->form;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetadata(): array
    {
        return $this->formMetadata;
    }

    /**
     * Update metadata values.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function updateMetadata(array $metadata): self
    {
        $this->formMetadata = array_merge($this->formMetadata, $metadata);

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->formMetadata['id'] ?? null,
            'name' => $this->formMetadata['name'] ?? null,
            'slug' => $this->formMetadata['slug'] ?? null,
            'description' => $this->formMetadata['description'] ?? null,
            'settings' => $this->formMetadata['settings'] ?? [],
            'schema' => $this->schema->toArray(),
        ];
    }

    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR);
    }

    /**
     * Add a section to the schema.
     *
     * @param  array<string, mixed>  $sectionData
     */
    public function addSection(array $sectionData): self
    {
        if ($this->form instanceof Form) {
            $this->form->addSection($sectionData);
            $this->schema = $this->form->getFormSchema();
        } else {
            $id = Str::ulid()->toString();

            $newSection = FormSectionData::from(array_merge($sectionData, [
                'id' => $id,
                'code' => $id,
                'sortOrder' => $this->schema->sections->count(),
            ]));

            $this->schema->sections[] = $newSection;
        }

        return $this;
    }

    /**
     * Update a section in the schema.
     *
     * @param  array<string, mixed>  $sectionData
     */
    public function updateSection(string $sectionId, array $sectionData): self
    {
        if ($this->form instanceof Form) {
            $this->form->updateSection($sectionId, $sectionData);
            $this->schema = $this->form->getFormSchema();
        } else {
            [$sectionIndex, $section] = $this->findSectionWithIndex($sectionId);

            $merged = array_merge($section->toArray(), $sectionData);

            if (array_key_exists('settings', $sectionData)) {
                $merged['settings'] = array_merge($section->settings, $sectionData['settings']);
            }

            $updatedSection = FormSectionData::from($merged);

            $this->schema->sections->offsetSet($sectionIndex, $updatedSection);
        }

        return $this;
    }

    /**
     * Delete a section from the schema.
     */
    public function deleteSection(string $sectionId): self
    {
        if ($this->form instanceof Form) {
            $this->form->deleteSection($sectionId);
            $this->schema = $this->form->getFormSchema();
        } else {
            [$sectionIndex] = $this->findSectionWithIndex($sectionId);
            $this->schema->sections->offsetUnset($sectionIndex);
        }

        return $this;
    }

    /**
     * Toggle section active state.
     */
    public function toggleSectionActive(string $sectionId, bool $active): self
    {
        return $this->updateSection($sectionId, ['active' => $active]);
    }

    /**
     * Reorder sections in the schema.
     *
     * @param  array<int, string>  $codes
     */
    public function reorderSections(array $codes): self
    {
        if ($this->form instanceof Form) {
            $this->form->reorderSections($codes);
            $this->schema = $this->form->getFormSchema();
        } else {
            $this->schema->sections = $this->reorderCollection(
                $this->schema->sections,
                $codes,
                'code',
                FormSectionData::class
            );
        }

        return $this;
    }

    /**
     * Add a field to a section.
     *
     * @param  array<string, mixed>  $fieldData
     */
    public function addField(string $sectionId, array $fieldData): self
    {
        if ($this->form instanceof Form) {
            $this->form->addField($sectionId, $fieldData);
            $this->schema = $this->form->getFormSchema();
        } else {
            $section = $this->findSectionOrFail($sectionId);
            $id = Str::ulid()->toString();

            $newField = FormFieldData::from(array_merge(
                $this->normalizeFieldData($fieldData),
                [
                    'id' => $id,
                    'code' => $id,
                    'sortOrder' => $section->fields->count(),
                ]
            ));

            $section->fields[] = $newField;
        }

        return $this;
    }

    /**
     * Update a field in a section.
     *
     * @param  array<string, mixed>  $fieldData
     *
     * @throws Throwable
     */
    public function updateField(string $sectionId, string $fieldId, array $fieldData): self
    {
        if ($this->form instanceof Form) {
            $this->form->updateField($sectionId, $fieldId, $fieldData);
            $this->schema = $this->form->getFormSchema();
        } else {
            [$section, $fieldIndex] = $this->findFieldInSection($sectionId, $fieldId);
            $currentField = $section->fields[$fieldIndex];

            $mergedData = array_merge(
                $currentField->toArray(),
                $this->normalizeFieldData($fieldData, $currentField->toArray())
            );

            $section->fields->offsetSet($fieldIndex, FormFieldData::from($mergedData));
        }

        return $this;
    }

    /**
     * Delete a field from a section.
     */
    public function deleteField(string $sectionId, string $fieldId): self
    {
        if ($this->form instanceof Form) {
            $this->form->deleteField($sectionId, $fieldId);
            $this->schema = $this->form->getFormSchema();
        } else {
            [$section, $fieldIndex] = $this->findFieldInSection($sectionId, $fieldId);
            $section->fields->offsetUnset($fieldIndex);
        }

        return $this;
    }

    /**
     * Toggle field active state.
     */
    public function toggleFieldActive(string $sectionId, string $fieldId, bool $active): self
    {
        return $this->updateField($sectionId, $fieldId, ['active' => $active]);
    }

    /**
     * Reorder fields within a section.
     *
     * @param  array<int, string>  $codes
     */
    public function reorderFields(string $sectionId, array $codes): self
    {
        if ($this->form instanceof Form) {
            $this->form->reorderFields($sectionId, $codes);
            $this->schema = $this->form->getFormSchema();
        } else {
            $section = $this->findSectionOrFail($sectionId);
            $section->fields = $this->reorderCollection(
                $section->fields,
                $codes,
                'code',
                FormFieldData::class
            );
        }

        return $this;
    }

    /**
     * Move a field from one section to another.
     */
    public function moveField(string $fieldId, string $fromSectionId, string $toSectionId, int $newPosition): self
    {
        $fromSection = $this->findSectionOrFail($fromSectionId);
        $toSection = $this->findSectionOrFail($toSectionId);

        $fieldIndex = $fromSection->fields->toCollection()->search(
            fn (FormFieldData $f): bool => $f->id === $fieldId
        );

        if ($fieldIndex === false) {
            return $this;
        }

        $field = $fromSection->fields[$fieldIndex];
        $fromSection->fields->offsetUnset($fieldIndex);

        // Reindex source section fields
        $fromSection->fields = new DataCollection(
            FormFieldData::class,
            $fromSection->fields->toCollection()->values()->each(
                fn (FormFieldData $f, int $i): int => $f->sortOrder = $i
            )->toArray()
        );

        // Insert field into target section at new position
        $targetFieldsArray = $toSection->fields->toArray();
        $field->sortOrder = $newPosition;
        array_splice($targetFieldsArray, $newPosition, 0, [$field->toArray()]);

        // Reindex target section fields
        foreach ($targetFieldsArray as $i => &$f) {
            $f['sortOrder'] = $i;
        }

        unset($f);

        $toSection->fields = new DataCollection(FormFieldData::class, $targetFieldsArray);

        // Persist to database if in database-backed mode
        if ($this->form instanceof Form) {
            $this->form->updateFormSchema($this->schema);
        }

        return $this;
    }

    /**
     * Update the entire schema.
     */
    public function updateSchema(FormSchemaData $schema): self
    {
        if ($this->form instanceof Form) {
            $this->form->updateFormSchema($schema);
        }

        $this->schema = $schema;

        return $this;
    }

    /**
     * Refresh the schema from the Form model (if available).
     */
    public function refresh(): self
    {
        if ($this->form instanceof Form) {
            $this->form = $this->form->fresh();
            if ($this->form) {
                $this->schema = $this->form->getFormSchema();
            }
        }

        return $this;
    }

    private function findSectionOrFail(string $sectionId): FormSectionData
    {
        $section = $this->schema->sections
            ->toCollection()
            ->firstWhere('id', $sectionId);

        throw_if(
            ! $section,
            InvalidArgumentException::class,
            sprintf("Section with ID '%s' not found", $sectionId)
        );

        return $section;
    }

    /**
     * @return array{int, FormSectionData}
     */
    private function findSectionWithIndex(string $sectionId): array
    {
        $sectionIndex = $this->schema->sections
            ->toCollection()
            ->search(fn (FormSectionData $s): bool => $s->id === $sectionId);

        throw_if(
            $sectionIndex === false,
            InvalidArgumentException::class,
            sprintf("Section with ID '%s' not found", $sectionId)
        );

        return [$sectionIndex, $this->schema->sections[$sectionIndex]];
    }

    /**
     * @return array{FormSectionData, int}
     *
     * @throws Throwable
     */
    private function findFieldInSection(string $sectionId, string $fieldId): array
    {
        $section = $this->findSectionOrFail($sectionId);
        $fieldIndex = $section->fields
            ->toCollection()
            ->search(fn (FormFieldData $f): bool => $f->id === $fieldId);

        throw_if(
            $fieldIndex === false,
            InvalidArgumentException::class,
            sprintf("Field with ID '%s' not found", $fieldId)
        );

        return [$section, $fieldIndex];
    }

    /**
     * Normalize field data with proper defaults.
     *
     * @param  array<string, mixed>  $fieldData
     * @param  array<string, mixed>  $existingData
     * @return array<string, mixed>
     */
    private function normalizeFieldData(array $fieldData, array $existingData = []): array
    {
        $fieldData += [
            'validationRules' => $existingData['validationRules'] ?? [],
            'settings' => $existingData['settings'] ?? [],
            'options' => $existingData['options'] ?? [],
        ];

        $fieldData['validationRules'] = $this->ensureDataCollection(
            $fieldData['validationRules'],
            ValidationRuleData::class
        );

        $fieldData['options'] = $this->ensureDataCollection(
            $fieldData['options'],
            FormFieldOptionData::class
        );

        $fieldData['settings'] = match (true) {
            $fieldData['settings'] instanceof FormFieldSettingsData => $fieldData['settings'],
            is_array($fieldData['settings']) => FormFieldSettingsData::from($fieldData['settings']),
            default => new FormFieldSettingsData,
        };

        return $fieldData;
    }

    /**
     * @template T
     *
     * @param  class-string<T>  $class
     * @return DataCollection<array-key, T>
     */
    private function ensureDataCollection(mixed $value, string $class): DataCollection
    {
        return match (true) {
            $value instanceof DataCollection => $value,
            is_array($value) => new DataCollection($class, $value),
            default => new DataCollection($class, [])
        };
    }

    /**
     * @template T
     *
     * @param  DataCollection<array-key, T>  $collection
     * @param  array<int, string>  $codes
     * @param  class-string<T>  $class
     * @return DataCollection<array-key, T>
     */
    private function reorderCollection(
        DataCollection $collection,
        array $codes,
        string $property,
        string $class
    ): DataCollection {
        $items = $collection->toCollection();

        $reordered = collect($codes)
            ->map(fn (string $code, int $index): mixed => $items->firstWhere($property, $code))
            ->filter()
            ->each(function (mixed $item, int $index): void {
                $item->sortOrder = $index;
            })
            ->values();

        return new DataCollection($class, $reordered->toArray());
    }
}
