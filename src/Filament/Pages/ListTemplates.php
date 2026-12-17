<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Pages;

use BackedEnum;
use FilaForms\Core\FilaFormsPlugin;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\On;
use UnitEnum;

class ListTemplates extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-group';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filaforms::filament.pages.list-templates';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return FilaFormsPlugin::get()?->getNavigationGroup()
            ?? __('filaforms::admin.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('filaforms::admin.templates.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('filaforms::admin.templates.page_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('filaforms::admin.templates.page_description');
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return FilaFormsPlugin::get()?->getTemplatesSlug() ?? 'forms/templates';
    }

    #[On('select-template')]
    public function handleSelectTemplate(string $key): void
    {
        $this->redirect(ViewTemplate::getUrl(['key' => $key]));
    }
}
