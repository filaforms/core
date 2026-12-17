<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use Filament\Forms\Components\Checkbox;

final readonly class CheckboxComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): Checkbox
    {
        $component = Checkbox::make('custom_fields.'.$field->code)->inline(false);

        if ($field->default !== null && isset($field->default[0])) {
            $component->default($field->default[0] === '1');
        }

        return $component;
    }
}
