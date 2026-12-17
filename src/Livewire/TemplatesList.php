<?php

declare(strict_types=1);

namespace FilaForms\Core\Livewire;

use FilaForms\Core\Support\FormTemplates;
use Illuminate\Contracts\View\View;
use Livewire\Component as LivewireComponent;

class TemplatesList extends LivewireComponent
{
    public string $search = '';

    public string $activeCategory = '';

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getFilteredTemplates(): array
    {
        $templates = FormTemplates::getTemplates();

        if ($this->activeCategory !== '') {
            $templates = array_filter(
                $templates,
                fn (array $template): bool => ($template['category'] ?? '') === $this->activeCategory,
            );
        }

        if ($this->search !== '') {
            $search = mb_strtolower($this->search);
            $templates = array_filter(
                $templates,
                fn (array $template): bool => str_contains(mb_strtolower($template['name']), $search)
                    || str_contains(mb_strtolower($template['description'] ?? ''), $search)
                    || str_contains(mb_strtolower($template['category'] ?? ''), $search),
            );
        }

        return $templates;
    }

    /**
     * @return array<int, string>
     */
    public function getCategories(): array
    {
        return array_keys(FormTemplates::getTemplatesByCategory());
    }

    /**
     * @param  array<string, mixed>  $template
     */
    public function getFieldCount(array $template): int
    {
        return array_sum(array_map(
            fn (array $section): int => count($section['fields']),
            $template['sections'],
        ));
    }

    public function selectTemplate(string $key): void
    {
        $this->dispatch('select-template', key: $key);
    }

    public function render(): View
    {
        return view('filaforms::livewire.templates-list');
    }
}
