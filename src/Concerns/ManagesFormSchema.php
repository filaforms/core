<?php

declare(strict_types=1);

namespace FilaForms\Core\Concerns;

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSectionData;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Exceptions\InvalidDataCollectionOperation;
use Throwable;

trait ManagesFormSchema
{
    /**
     * @param  array<string, mixed>  $fieldData
     *
     * @throws InvalidDataCollectionOperation
     */
    public function addField(string $sectionId, array $fieldData): void
    {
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
        $this->persistSchema();
    }

    /**
     * @param  array<string, mixed>  $fieldData
     *
     * @throws Throwable
     */
    public function updateField(string $sectionId, string $fieldId, array $fieldData): void
    {
        [$section, $fieldIndex] = $this->findFieldInSection($sectionId, $fieldId);
        $currentField = $section->fields[$fieldIndex];

        // Preserve existing data that isn't being updated
        $mergedData = array_merge(
            $currentField->toArray(),
            $this->normalizeFieldData($fieldData, $currentField->toArray())
        );

        $section->fields->offsetSet($fieldIndex, FormFieldData::from($mergedData));
        $this->persistSchema();
    }

    public function deleteField(string $sectionId, string $fieldId): void
    {
        [$section, $fieldIndex] = $this->findFieldInSection($sectionId, $fieldId);
        $section->fields->offsetUnset($fieldIndex);
        $this->persistSchema();
    }

    public function toggleFieldActive(string $sectionId, string $fieldId, bool $active): void
    {
        $this->updateField($sectionId, $fieldId, ['active' => $active]);
    }

    /**
     * @param  array<string, mixed>  $sectionData
     *
     * @throws InvalidDataCollectionOperation
     */
    public function addSection(array $sectionData): void
    {
        $schema = $this->getFormSchema();
        $id = Str::ulid()->toString();

        $newSection = FormSectionData::from(array_merge($sectionData, [
            'id' => $id,
            'code' => $id,
            'sortOrder' => $schema->sections->count(),
        ]));

        $schema->sections[] = $newSection;
        $this->persistSchema();
    }

    /**
     * @param  array<string, mixed>  $sectionData
     *
     * @throws InvalidDataCollectionOperation
     */
    public function updateSection(string $sectionId, array $sectionData): void
    {
        [$sectionIndex, $section] = $this->findSectionWithIndex($sectionId);

        $merged = array_merge($section->toArray(), $sectionData);

        if (array_key_exists('settings', $sectionData)) {
            $merged['settings'] = array_merge($section->settings, $sectionData['settings']);
        }

        $updatedSection = FormSectionData::from($merged);

        $this->getFormSchema()->sections->offsetSet($sectionIndex, $updatedSection);
        $this->persistSchema();
    }

    public function deleteSection(string $sectionId): void
    {
        [$sectionIndex] = $this->findSectionWithIndex($sectionId);
        $this->getFormSchema()->sections->offsetUnset($sectionIndex);
        $this->persistSchema();
    }

    public function toggleSectionActive(string $sectionId, bool $active): void
    {
        $this->updateSection($sectionId, ['active' => $active]);
    }

    /**
     * @param  array<int, string>  $codes
     */
    public function reorderFields(string $sectionId, array $codes): void
    {
        $section = $this->findSectionOrFail($sectionId);
        $section->fields = $this->reorderCollection(
            $section->fields,
            $codes,
            'code',
            FormFieldData::class
        );
        $this->persistSchema();
    }

    /**
     * @param  array<int, string>  $codes
     */
    public function reorderSections(array $codes): void
    {
        $schema = $this->getFormSchema();
        $schema->sections = $this->reorderCollection(
            $schema->sections,
            $codes,
            'code',
            FormSectionData::class
        );
        $this->persistSchema();
    }

    private function findSectionOrFail(string $sectionId): FormSectionData
    {
        $section = $this->getFormSchema()->sections
            ->toCollection()
            ->firstWhere('id', $sectionId);

        throw_if(
            ! $section,
            InvalidArgumentException::class,
            sprintf("Section with ID '%s' not found", $sectionId)
        );

        return $section;
    }

    private function findSectionWithIndex(string $sectionId): array
    {
        $schema = $this->getFormSchema();
        $sectionIndex = $schema->sections
            ->toCollection()
            ->search(fn (FormSectionData $s): bool => $s->id === $sectionId);

        throw_if(
            $sectionIndex === false,
            InvalidArgumentException::class,
            sprintf("Section with ID '%s' not found", $sectionId)
        );

        return [$sectionIndex, $schema->sections[$sectionIndex]];
    }

    /**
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
     * Normalize field data with proper defaults
     *
     * @param  array<string, mixed>  $fieldData
     * @param  array<string, mixed>  $existingData
     * @return array<string, mixed>
     */
    private function normalizeFieldData(array $fieldData, array $existingData = []): array
    {
        // Set defaults from existing data if not provided
        $fieldData += [
            'validationRules' => $existingData['validationRules'] ?? [],
            'settings' => $existingData['settings'] ?? [],
            'options' => $existingData['options'] ?? [],
        ];

        // Convert arrays to proper data objects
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
            ->map(fn (string $code, int $index) => $items->firstWhere($property, $code))
            ->filter()
            ->each(fn ($item, $index): int => $item->sortOrder = $index)
            ->values();

        return new DataCollection($class, $reordered->toArray());
    }

    private function persistSchema(): void
    {
        $this->updateFormSchema($this->getFormSchema());
    }
}
