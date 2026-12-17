<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Support\Utils;
use Filament\Forms\Components\DatePicker;

final readonly class DateComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): DatePicker
    {
        $displayFormat = FilaFormsPlugin::get()?->getDateFormat()
            ?? config('filaforms.formats.date', 'Y-m-d');

        $component = DatePicker::make('custom_fields.'.$field->code)
            ->native(false)
            ->format('Y-m-d')
            ->displayFormat($displayFormat)
            ->placeholder(Utils::formatToPlaceholder($displayFormat));

        if ($field->default !== null && isset($field->default[0])) {
            $component->default($field->default[0]);
        }

        return $component;
    }
}
