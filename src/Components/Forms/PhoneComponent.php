<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use Filament\Forms\Components\TextInput;

final readonly class PhoneComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): TextInput
    {
        $phoneConfig = config('filaforms.formats.phone', []);
        $pattern = $phoneConfig['pattern'] ?? '/^\d{10}$/';
        $mask = $phoneConfig['mask'] ?? '(999) 999-9999';
        $placeholder = array_key_exists('placeholder', $phoneConfig)
            ? $phoneConfig['placeholder']
            : '(XXX) XXX-XXXX';

        $component = TextInput::make('custom_fields.'.$field->code)
            ->tel()
            ->maxLength(20)
            ->suffixIcon('heroicon-m-phone')
            ->autocomplete('tel')
            ->mask($mask)
            ->placeholder($field->placeholder ?? $placeholder)
            ->stripCharacters(['(', ')', ' ', '-', '+'])
            ->dehydrateStateUsing(fn (?string $state): ?string => filled(trim((string) $state)) ? trim((string) $state) : null)
            ->rule('regex:'.$pattern)
            ->validationMessages([
                'regex' => __('filaforms::public.form.validation.phone', ['format' => str_replace('9', 'X', $mask)]),
            ]);

        if ($field->default !== null && isset($field->default[0])) {
            $component->default($field->default[0]);
        }

        return $component;
    }
}
