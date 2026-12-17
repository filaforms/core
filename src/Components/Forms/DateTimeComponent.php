<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Support\Utils;
use Filament\Forms\Components\DateTimePicker;

final readonly class DateTimeComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): DateTimePicker
    {
        $displayFormat = FilaFormsPlugin::get()?->getDateTimeFormat()
            ?? config('filaforms.formats.datetime', 'Y-m-d H:i:s');

        $component = DateTimePicker::make('custom_fields.'.$field->code)
            ->native(false)
            ->format('Y-m-d H:i:s')
            ->displayFormat($displayFormat)
            ->placeholder(Utils::formatToPlaceholder($displayFormat));

        if ($field->default !== null && isset($field->default[0])) {
            $component->default($field->default[0]);
        }

        return $component;
    }
}
