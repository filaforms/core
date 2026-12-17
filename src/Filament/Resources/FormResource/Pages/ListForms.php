<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Resources\FormResource\Pages;

use FilaForms\Core\Filament\Resources\FormResource;
use FilaForms\Core\Models\Form;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListForms extends ListRecords
{
    protected static string $resource = FormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->slideOver()
                ->successRedirectUrl(fn (Form $record): string => FormResource::getUrl('build', ['record' => $record])),
        ];
    }
}
