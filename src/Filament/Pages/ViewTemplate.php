<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Pages;

use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Filament\Resources\FormResource;
use FilaForms\Core\Support\FormTemplates;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\On;

class ViewTemplate extends Page
{
    protected static string $layout = 'filament-panels::components.layout.base';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filaforms::filament.pages.view-template';

    public string $templateKey = '';

    /** @var array<string, mixed> */
    public array $templateData = [];

    public string $backUrl = '';

    /** @var array<string, mixed> */
    public array $extraFormData = [];

    public function mount(string $key): void
    {
        $this->templateKey = $key;
        $this->templateData = FormTemplates::getTemplate($key) ?? [];

        if ($this->templateData === []) {
            $this->redirect(ListTemplates::getUrl());

            return;
        }

        $this->backUrl = ListTemplates::getUrl();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->templateData['name'] ?? '';
    }

    public static function getSlug(?Panel $panel = null): string
    {
        $templatesSlug = FilaFormsPlugin::get()?->getTemplatesSlug() ?? 'forms/templates';

        return $templatesSlug.'/{key}';
    }

    #[On('template-form-created')]
    public function handleFormCreated(string $formId): void
    {
        $this->redirect(
            FormResource::getUrl('build', ['record' => $formId]),
        );
    }
}
