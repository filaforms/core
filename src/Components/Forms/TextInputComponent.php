<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use Filament\Forms\Components\TextInput;

final readonly class TextInputComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): TextInput
    {
        $component = TextInput::make('custom_fields.'.$field->code)
            ->maxLength(255);

        if ($field->default !== null && isset($field->default[0])) {
            $component->default($field->default[0]);
        }

        return $component;
    }
}
