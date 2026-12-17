<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use Filament\Forms\Components\ToggleButtons;

final readonly class ToggleButtonsComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): ToggleButtons
    {
        $component = ToggleButtons::make('custom_fields.'.$field->code)->inline(false);

        // Build options from field options
        $options = $this->getOptions($field);
        $component->options($options);

        // Apply color support if enabled
        if ($field->settings->enableOptionColors) {
            $colorMapping = $this->getColorMapping($field);
            if ($colorMapping !== []) {
                $component->colors($colorMapping);
            }
        }

        if ($field->default !== null && isset($field->default[0])) {
            $component->default($field->default[0]);
        }

        return $component;
    }

    /**
     * @return array<string, string>
     */
    private function getOptions(FormFieldData $field): array
    {
        return $field->options
            ->toCollection()
            ->mapWithKeys(fn (FormFieldOptionData $opt): array => [$opt->value => $opt->getLabel()])
            ->toArray();
    }

    /**
     * @return array<string, string>
     */
    private function getColorMapping(FormFieldData $field): array
    {
        return $field->options
            ->toCollection()
            ->filter(fn (FormFieldOptionData $opt): bool => filled($opt->color))
            ->mapWithKeys(fn (FormFieldOptionData $opt): array => [$opt->value => $opt->color])
            ->toArray();
    }
}
