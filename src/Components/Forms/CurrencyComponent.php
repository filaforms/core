<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;

final readonly class CurrencyComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): TextInput
    {
        return TextInput::make('custom_fields.'.$field->code)
            ->prefix('$')
            ->numeric()
            ->inputMode('decimal')
            ->step(0.01)
            ->minValue(0)
            ->default($field->default[0] ?? 0)
            ->rules(['numeric', 'min:0'])
            ->formatStateUsing(fn (mixed $state): string => number_format((float) $state, 2))
            ->dehydrateStateUsing(fn (mixed $state): float => Str::of($state)->replace(['$', ','], '')->toFloat());
    }
}
