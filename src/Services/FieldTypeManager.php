<?php

declare(strict_types=1);

namespace FilaForms\Core\Services;

use FilaForms\Core\Contracts\FieldTypeCapabilities;
use FilaForms\Core\Contracts\FieldTypeInterface;
use FilaForms\Core\Data\Fields\FieldTypeData;
use FilaForms\Core\Enums\FieldTypeCapability;
use FilaForms\Core\FieldTypes\Definitions\CheckboxFieldType;
use FilaForms\Core\FieldTypes\Definitions\CheckboxListFieldType;
use FilaForms\Core\FieldTypes\Definitions\ColorPickerFieldType;
use FilaForms\Core\FieldTypes\Definitions\CurrencyFieldType;
use FilaForms\Core\FieldTypes\Definitions\DateFieldType;
use FilaForms\Core\FieldTypes\Definitions\DateTimeFieldType;
use FilaForms\Core\FieldTypes\Definitions\EmailFieldType;
use FilaForms\Core\FieldTypes\Definitions\FileUploadFieldType;
use FilaForms\Core\FieldTypes\Definitions\LineItemsFieldType;
use FilaForms\Core\FieldTypes\Definitions\LinkFieldType;
use FilaForms\Core\FieldTypes\Definitions\MarkdownEditorFieldType;
use FilaForms\Core\FieldTypes\Definitions\MultiSelectFieldType;
use FilaForms\Core\FieldTypes\Definitions\NumberFieldType;
use FilaForms\Core\FieldTypes\Definitions\PhoneFieldType;
use FilaForms\Core\FieldTypes\Definitions\RadioFieldType;
use FilaForms\Core\FieldTypes\Definitions\RichEditorFieldType;
use FilaForms\Core\FieldTypes\Definitions\SectionDividerFieldType;
use FilaForms\Core\FieldTypes\Definitions\SelectFieldType;
use FilaForms\Core\FieldTypes\Definitions\SignatureFieldType;
use FilaForms\Core\FieldTypes\Definitions\TagsInputFieldType;
use FilaForms\Core\FieldTypes\Definitions\TextareaFieldType;
use FilaForms\Core\FieldTypes\Definitions\TextFieldType;
use FilaForms\Core\FieldTypes\Definitions\ToggleButtonsFieldType;
use FilaForms\Core\FieldTypes\Definitions\ToggleFieldType;
use FilaForms\Core\FilaFormsPlugin;
use Illuminate\Support\Collection;

/**
 * Manages field type definitions for FilaForms.
 *
 * Uses instance-level caching (Octane-safe) via once() helper.
 * Register as scoped() in service provider for proper request isolation.
 */
final class FieldTypeManager
{
    /**
     * Default field types provided by FilaForms
     *
     * @var array<int, class-string<FieldTypeInterface>>
     */
    public const DEFAULT_FIELD_TYPES = [
        TextFieldType::class,
        TextareaFieldType::class,
        NumberFieldType::class,
        CurrencyFieldType::class,
        DateFieldType::class,
        DateTimeFieldType::class,
        SelectFieldType::class,
        RadioFieldType::class,
        MultiSelectFieldType::class,
        CheckboxListFieldType::class,
        CheckboxFieldType::class,
        ToggleFieldType::class,
        ToggleButtonsFieldType::class,
        FileUploadFieldType::class,
        RichEditorFieldType::class,
        MarkdownEditorFieldType::class,
        ColorPickerFieldType::class,
        TagsInputFieldType::class,
        PhoneFieldType::class,
        EmailFieldType::class,
        LinkFieldType::class,
    ];

    /**
     * Get field type by key
     */
    public function get(string $key): ?FieldTypeData
    {
        return $this->all()->firstWhere('key', $key);
    }

    /**
     * Check if field type exists
     */
    public function has(string $key): bool
    {
        return $this->get($key) instanceof FieldTypeData;
    }

    /**
     * Get all field types as collection (cached per instance via once())
     */
    public function all(): Collection
    {
        return $this->getCachedData()['types'];
    }

    /**
     * Get all cached data (types and instances) in single pass
     *
     * @return array{types: Collection<string, FieldTypeData>, instances: Collection<string, FieldTypeInterface>}
     */
    private function getCachedData(): array
    {
        return once(function (): array {
            $types = [];
            $instances = [];

            foreach ($this->getFilteredFieldTypes() as $fieldTypeClass) {
                /** @var FieldTypeInterface $fieldType */
                $fieldType = new $fieldTypeClass;
                $key = $fieldType->data->key;

                // Cache the instance for capability checking
                $instances[$key] = $fieldType;

                // Build the FieldTypeData
                $types[$key] = new FieldTypeData(
                    key: $key,
                    label: $fieldType->data->label,
                    icon: $fieldType->data->icon,
                    priority: $fieldType->data->priority,
                    dataType: $fieldType->data->dataType,
                    tableColumn: $fieldType->data->tableColumn,
                    tableFilter: $fieldType->data->tableFilter,
                    formComponent: $fieldType->data->formComponent,
                    infolistEntry: $fieldType->data->infolistEntry,
                    searchable: $fieldType->data->searchable,
                    sortable: $fieldType->data->sortable,
                    filterable: $fieldType->data->filterable,
                    encryptable: $fieldType->data->encryptable ?? false,
                    withoutUserOptions: $fieldType->data->withoutUserOptions ?? false,
                    acceptsArbitraryValues: $fieldType->data->acceptsArbitraryValues ?? false,
                    validationRules: $fieldType->data->validationRules,
                    settingsDataClass: $fieldType->data->settingsDataClass,
                    settingsSchema: $fieldType->data->settingsSchema,
                    postSubmissionComponent: $fieldType->data->postSubmissionComponent,
                    scripts: $fieldType->data->scripts,
                    onFieldTypeSelected: $fieldType->data->onFieldTypeSelected,
                    eagerLoad: $fieldType->data->eagerLoad,
                    exclusiveGroup: $fieldType->data->exclusiveGroup,
                );
            }

            return [
                'types' => collect($types)->sortBy('priority'),
                'instances' => collect($instances),
            ];
        });
    }

    /**
     * Get field type keys grouped by their exclusive group.
     *
     * @return array<string, array<int, string>>
     */
    public function getExclusiveGroupTypes(): array
    {
        return once(fn (): array => $this->all()
            ->filter(fn (FieldTypeData $type): bool => $type->exclusiveGroup !== null)
            ->groupBy('exclusiveGroup')
            ->map(fn (Collection $types): array => $types->pluck('key')->all())
            ->all());
    }

    /**
     * Get all field type keys that are blocked by exclusive groups given existing types.
     *
     * @param  array<int, string>  $existingTypes
     * @return array<int, string>
     */
    public function getBlockedByExclusiveGroups(array $existingTypes, ?string $excludeType = null): array
    {
        $blocked = [];

        foreach ($this->getExclusiveGroupTypes() as $groupKeys) {
            if (array_intersect($groupKeys, $existingTypes) !== []) {
                array_push($blocked, ...$groupKeys);
            }
        }

        $blocked = array_unique($blocked);

        if ($excludeType !== null) {
            return array_values(array_diff($blocked, [$excludeType]));
        }

        return $blocked;
    }

    /**
     * Check if field type supports specific feature
     */
    public function typeSupports(string $type, string $feature): bool
    {
        $fieldType = $this->get($type);
        if (! $fieldType instanceof FieldTypeData) {
            return false;
        }

        return match ($feature) {
            'options' => $fieldType->dataType->isChoiceField(),
            'searchable' => $fieldType->searchable,
            'sortable' => $fieldType->sortable,
            'filterable' => $fieldType->filterable,
            'acceptsArbitraryValues' => $fieldType->acceptsArbitraryValues,
            default => false,
        };
    }

    /**
     * Get field data type enum for a field type
     */
    public function getDataType(string $type): ?object
    {
        $fieldType = $this->get($type);

        return $fieldType instanceof FieldTypeData ? $fieldType->dataType : null;
    }

    /**
     * Check if field supports text-based validation (min/max length)
     */
    public function supportsTextValidation(string $type): bool
    {
        $dataType = $this->getDataType($type);

        return $dataType && in_array($dataType->value, ['string', 'text']);
    }

    /**
     * Check if field supports numeric validation (min/max value)
     */
    public function supportsNumericValidation(string $type): bool
    {
        $dataType = $this->getDataType($type);

        return $dataType && in_array($dataType->value, ['numeric', 'float']);
    }

    /**
     * Check if field type supports specific capability (FilaForms extension)
     */
    public function supportsCapability(string $type, string $capability): bool
    {
        $fieldTypeData = $this->get($type);
        if (! $fieldTypeData instanceof FieldTypeData) {
            return false;
        }

        // Get cached field type instance from capabilities cache
        $instance = $this->getFieldTypeInstance($type);

        if (! $instance instanceof FieldTypeInterface) {
            return false;
        }

        // Check if it implements FieldTypeCapabilities
        if (! $instance instanceof FieldTypeCapabilities) {
            // Smart defaults based on field data type instead of blanket true
            return match ($capability) {
                'options' => $fieldTypeData->dataType->isChoiceField(),
                'validation' => true,
                'placeholder' => true,
                'description' => true,
                'settings' => $fieldTypeData->settingsSchema !== null || in_array($fieldTypeData->key, ['select', 'multi-select'], true),
                'default_value' => ! in_array($fieldTypeData->key, ['signature', 'file-upload', 'section-divider', 'line-items', 'link'], true),
                default => false,
            };
        }

        $enumCapability = FieldTypeCapability::tryFrom($capability);
        if (! $enumCapability) {
            return false;
        }

        return $instance->supportsCapability($enumCapability);
    }

    /**
     * Get field type instance by key (uses cached instances)
     */
    public function getFieldTypeInstance(string $key): ?FieldTypeInterface
    {
        return $this->getCachedData()['instances']->get($key);
    }

    /**
     * Get filtered field types based on FilaForms configuration
     *
     * @return Collection<int, string>
     */
    private function getFilteredFieldTypes(): Collection
    {
        // Get all field types (FilaForms default + custom types)
        $allFieldTypes = array_merge(
            self::DEFAULT_FIELD_TYPES,
            $this->getCustomFilaFormsFieldTypes()
        );

        // Apply config restrictions
        $enabled = config('filaforms.field_types.enabled', []);
        $disabled = config('filaforms.field_types.disabled', []);
        $plugin = FilaFormsPlugin::get();

        // Skip filtering if no restrictions
        if (empty($enabled) && empty($disabled) && ! $plugin instanceof FilaFormsPlugin) {
            return collect($allFieldTypes);
        }

        // Build key-to-class map with single instantiation per class
        $keyToClass = [];
        foreach ($allFieldTypes as $class) {
            $instance = new $class;
            $keyToClass[$instance->data->key] = $class;
        }

        // Apply all filters at once
        $filteredKeys = array_keys($keyToClass);

        if (! empty($enabled)) {
            $filteredKeys = array_intersect($filteredKeys, $enabled);
        }

        if (! empty($disabled)) {
            $filteredKeys = array_diff($filteredKeys, $disabled);
        }

        if ($plugin instanceof FilaFormsPlugin) {
            $filteredKeys = array_filter($filteredKeys, fn (string $key): bool => $plugin->isFieldTypeAllowed($key));
        }

        // Return filtered classes
        return collect(array_map(fn (string $key): string => $keyToClass[$key], $filteredKeys));
    }

    /**
     * Get custom field types specific to FilaForms
     *
     * @return array<int, string>
     */
    private function getCustomFilaFormsFieldTypes(): array
    {
        $builtInCustomTypes = [
            SectionDividerFieldType::class,
            LineItemsFieldType::class,
            SignatureFieldType::class,
        ];

        // Get field types registered via plugin
        $plugin = FilaFormsPlugin::get();
        $pluginRegisteredTypes = $plugin instanceof FilaFormsPlugin
            ? $plugin->getCustomFieldTypes()
            : [];

        return array_merge($builtInCustomTypes, $pluginRegisteredTypes);
    }
}
