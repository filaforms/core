<?php

declare(strict_types=1);

namespace FilaForms\Core\Livewire;

use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\FormTemplates;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Livewire\Component as LivewireComponent;

class TemplatePreview extends LivewireComponent
{
    public string $templateKey = '';

    public string $backUrl = '';

    /** @var array<string, mixed> */
    public array $templateData = [];

    /** @var array<string, mixed> */
    public array $previewSchema = [];

    /** @var array<string, mixed> */
    public array $extraFormData = [];

    public function mount(string $templateKey, string $backUrl = '', array $extraFormData = []): void
    {
        $this->templateKey = $templateKey;
        $this->backUrl = $backUrl;
        $this->extraFormData = $extraFormData;
        $this->templateData = FormTemplates::getTemplate($templateKey) ?? [];
        $this->previewSchema = FormTemplates::toFormSchemaArray($templateKey);
    }

    public function useTemplate(): void
    {
        if ($this->templateKey === '' || $this->templateData === []) {
            return;
        }

        $form = FormTemplates::createFormFromTemplate($this->templateKey, $this->extraFormData);

        if (! $form instanceof Form) {
            return;
        }

        Notification::make()
            ->title(__('filaforms::admin.templates.notifications.created_title'))
            ->success()
            ->send();

        $this->dispatch('template-form-created', formId: (string) $form->id);
    }

    public function render(): View
    {
        return view('filaforms::livewire.template-preview');
    }
}
