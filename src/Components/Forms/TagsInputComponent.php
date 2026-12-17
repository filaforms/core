<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use Filament\Forms\Components\TagsInput;

final readonly class TagsInputComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): TagsInput
    {
        $component = TagsInput::make('custom_fields.'.$field->code);

        // Get suggestions from field options
        $suggestions = $this->getSuggestions($field);
        if ($suggestions !== []) {
            $component->suggestions($suggestions);
        }

        if ($field->default !== null) {
            $component->default($field->default);
        }

        return $component;
    }

    /**
     * @return array<string>
     */
    private function getSuggestions(FormFieldData $field): array
    {
        return $field->options
            ->toCollection()
            ->pluck('label')
            ->toArray();
    }
}
