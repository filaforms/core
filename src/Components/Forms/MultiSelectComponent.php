<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use Filament\Forms\Components\Select;

final readonly class MultiSelectComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): Select
    {
        $component = Select::make('custom_fields.'.$field->code)
            ->multiple()
            ->searchable();

        $options = $this->getOptions($field);
        $component->options($options);

        if ($field->settings->enableOptionColors && $this->hasColoredOptions($field)) {
            $options = $this->getColoredOptions($field);
            $component
                ->native(false)
                ->allowHtml()
                ->options($options);
        }

        // Re-key on the option set so DOM morph replaces the wrapped Select element
        // when options change (e.g. AI form refinement). Without this, the searchable
        // Select keeps its old <option> nodes after a Livewire re-render.
        $component->key($field->id.'-'.crc32(json_encode($options)));

        if ($field->default !== null) {
            $component->default($field->default);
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
    private function getColoredOptions(FormFieldData $field): array
    {
        return $field->options
            ->toCollection()
            ->mapWithKeys(function (FormFieldOptionData $opt): array {
                $label = $opt->getLabel();
                if (filled($opt->color)) {
                    $label = sprintf(
                        '<span class="flex items-center gap-2"><span class="w-3 h-3 rounded-full" style="background-color: %s"></span>%s</span>',
                        $opt->color,
                        e($opt->getLabel())
                    );
                }

                return [$opt->value => $label];
            })
            ->toArray();
    }
}
