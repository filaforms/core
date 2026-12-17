<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

final readonly class LinkComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): TextInput
    {
        return TextInput::make('custom_fields.'.$field->code)
            ->url()
            ->maxLength(2048)
            ->placeholder(__('filaforms::admin.field_types.link.placeholder'))
            ->suffixAction(
                Action::make('openUrl')
                    ->iconButton()
                    ->icon(Heroicon::GlobeAlt)
                    ->url(fn (?string $state): ?string => filter_var($state ?? '', FILTER_VALIDATE_URL) ? $state : null)
                    ->openUrlInNewTab()
                    ->visible(fn (?string $state): bool => (bool) filter_var($state ?? '', FILTER_VALIDATE_URL))
            )
            ->autocomplete('url')
            ->type('url');
    }
}
