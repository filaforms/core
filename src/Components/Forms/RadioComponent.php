<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use Filament\Forms\Components\Radio;

final readonly class RadioComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): Radio
    {
        $component = Radio::make('custom_fields.'.$field->code)->inline(false);

        // Build options from field options
        $options = $this->getOptions($field);
        $component->options($options);

        // Apply color descriptions if enabled
        if ($field->settings->enableOptionColors && $this->hasColoredOptions($field)) {
            $colorDescriptions = $this->getColorDescriptions($field);
            if ($colorDescriptions !== []) {
                $component->descriptions($colorDescriptions);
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

    private function hasColoredOptions(FormFieldData $field): bool
    {
        return $field->options
            ->toCollection()
            ->contains(fn (FormFieldOptionData $opt): bool => filled($opt->color));
    }

    /**
     * @return array<string, string>
     */
    private function getColorDescriptions(FormFieldData $field): array
    {
        return $field->options
            ->toCollection()
            ->filter(fn (FormFieldOptionData $opt): bool => filled($opt->color))
            ->mapWithKeys(function (FormFieldOptionData $opt): array {
                return [
                    $opt->value => sprintf(
                        '<span class="w-3 h-3 rounded-full inline-block" style="background-color: %s"></span>',
                        $opt->color
                    ),
                ];
            })
            ->toArray();
    }
}
