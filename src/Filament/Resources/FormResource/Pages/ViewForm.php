<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Resources\FormResource\Pages;

use FilaForms\Core\Filament\Actions\ShareFormAction;
use FilaForms\Core\Filament\Resources\FormResource;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Schemas\FormInfolist;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;

class ViewForm extends ViewRecord
{
    protected static string $resource = FormResource::class;

    public static function getNavigationLabel(): string
    {
        return __('filaforms::admin.pages.view.title');
    }

    public function getTitle(): string
    {
        /** @var Form $record */
        $record = $this->record;

        return $record->name;
    }

    public function infolist(Schema $schema): Schema
    {
        /** @var Form $record */
        $record = $this->record;

        return FormInfolist::configure($schema, $record);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->icon('heroicon-o-pencil-square')
                ->size(Size::Small)
                ->slideOver()
                ->after(function (): void {
                    // Refresh the form after editing settings
                    $this->dispatch('form-updated');
                }),
            ShareFormAction::make()
                ->color('gray')
                ->record($this->record),
        ];
    }
}
