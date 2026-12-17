<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use Filament\Forms\Components\Textarea;

final readonly class TextareaFormComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): Textarea
    {
        $component = Textarea::make('custom_fields.'.$field->code)
            ->rows(3)
            ->maxLength(50000);

        if ($field->default !== null && isset($field->default[0])) {
            $component->default($field->default[0]);
        }

        return $component;
    }
}
