<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Resources\FormResource\Pages;

use BackedEnum;
use FilaForms\Core\Filament\Actions\ShareFormAction;
use FilaForms\Core\Filament\Resources\FormResource;
use FilaForms\Core\Models\Form;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Size;

class ViewFormBuilder extends ViewRecord
{
    protected static string $resource = FormResource::class;

    protected string $view = 'filaforms::filament.pages.form-builder-page';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return (string) __('filaforms::admin.form_builder.navigation_label');
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-numbered-list';

    public function getTitle(): string
    {
        /** @var Form $record */
        $record = $this->record;

        return $record->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->icon('heroicon-o-pencil-square')
                ->size(Size::Small)
                ->slideOver()
                ->after(function (): void {
                    $this->dispatch('form-updated');
                }),
            ShareFormAction::make()
                ->color('gray')
                ->record($this->record),
        ];
    }
}
