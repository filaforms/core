<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use Filament\Forms\Components\Toggle;

final readonly class ToggleComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): Toggle
    {
        $component = Toggle::make('custom_fields.'.$field->code)
            ->onColor('success')
            ->offColor('danger')
            ->inline(false);

        if ($field->default !== null && isset($field->default[0])) {
            $component->default($field->default[0] === '1');
        }

        return $component;
    }
}
