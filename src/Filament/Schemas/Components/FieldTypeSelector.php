<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Schemas\Components;

use FilaForms\Core\Data\Fields\FieldTypeData;
use FilaForms\Core\Livewire\ManageFormSection;
use FilaForms\Core\Services\FieldTypeManager;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Cache;

class FieldTypeSelector extends Select
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->native(false)
            ->allowHtml()
            ->searchable()
            ->selectablePlaceholder(false)
            ->searchDebounce(300)
            ->searchPrompt(__('filaforms::admin.field_types.search.prompt'))
            ->noSearchResultsMessage(__('filaforms::admin.field_types.search.no_results'))
            ->searchingMessage(__('filaforms::admin.field_types.search.searching'))
            ->getSearchResultsUsing(fn (string $search): array => $this->getSearchResults($search))
            ->options(fn (): array => $this->getAllFormattedOptions());
    }

    /**
     * Get all formatted options.
     *
     * @return array<string, string>
     */
    protected function getAllFormattedOptions(): array
    {
        $fieldTypeManager = app(FieldTypeManager::class);
        $fieldTypes = $fieldTypeManager->all();
        $disabled = $this->getDisabledExclusiveGroupTypes();

        $options = [];

        foreach ($fieldTypes as $fieldType) {
            if (in_array($fieldType->key, $disabled, true)) {
                continue;
            }

            $options[$fieldType->key] = $this->getHtmlOption($fieldType);
        }

        return $options;
    }

    /**
     * Get search results for the field types.
     *
     * @param  string  $search  The search query
     * @return array<string, string> The filtered and formatted options
     */
    public function getSearchResults(string $search): array
    {
        if (blank($search)) {
            return $this->getAllFormattedOptions();
        }

        $searchLower = mb_strtolower(trim($search));
        $fieldTypeManager = app(FieldTypeManager::class);
        $fieldTypes = $fieldTypeManager->all();
        $disabled = $this->getDisabledExclusiveGroupTypes();

        $filtered = $fieldTypes->filter(function (FieldTypeData $fieldType) use ($searchLower, $disabled): bool {
            if (in_array($fieldType->key, $disabled, true)) {
                return false;
            }

            return str_contains(mb_strtolower($fieldType->label), $searchLower) ||
                   str_contains(mb_strtolower($fieldType->key), $searchLower);
        });

        $options = [];

        foreach ($filtered as $fieldType) {
            $options[$fieldType->key] = $this->getHtmlOption($fieldType);
        }

        return $options;
    }

    /** @return array<int, string> */
    private function getDisabledExclusiveGroupTypes(): array
    {
        $livewire = $this->getLivewire();

        if (! $livewire instanceof ManageFormSection) {
            return [];
        }

        return app(FieldTypeManager::class)->getBlockedByExclusiveGroups(
            $livewire->getExistingFieldTypes(),
            $this->getState(),
        );
    }

    /**
     * Render an HTML option for the select field.
     *
     * @return string The rendered HTML for the option
     */
    public function getHtmlOption(FieldTypeData $fieldType): string
    {
        $cacheKey = 'filaforms-plugin-type-field-view-'.$fieldType->key;

        return Cache::remember(
            key: $cacheKey,
            ttl: 60,
            callback: function () use ($fieldType): string {
                /** @var view-string $viewName */
                $viewName = 'filaforms::filament.components.type-field';

                return (string) view($viewName)
                    ->with([
                        'label' => $fieldType->label,
                        'value' => $fieldType->key,
                        'icon' => $fieldType->icon,
                    ])
                    ->render();
            }
        );
    }
}
