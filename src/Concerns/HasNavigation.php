<?php

declare(strict_types=1);

namespace FilaForms\Core\Concerns;

use Closure;
use Filament\Support\Concerns\EvaluatesClosures;

trait HasNavigation
{
    use EvaluatesClosures;

    protected string|Closure|null $navigationGroup = null;

    protected string|Closure|null $formsSlug = null;

    protected string|Closure|null $templatesSlug = null;

    protected string|Closure|null $integrationsSlug = null;

    public function navigationGroup(string|Closure|null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): ?string
    {
        return $this->evaluate($this->navigationGroup);
    }

    public function formsSlug(string|Closure|null $slug): static
    {
        $this->formsSlug = $slug;

        return $this;
    }

    public function getFormsSlug(): ?string
    {
        return $this->evaluate($this->formsSlug);
    }

    public function templatesSlug(string|Closure|null $slug): static
    {
        $this->templatesSlug = $slug;

        return $this;
    }

    public function getTemplatesSlug(): ?string
    {
        return $this->evaluate($this->templatesSlug);
    }

    public function integrationsSlug(string|Closure|null $slug): static
    {
        $this->integrationsSlug = $slug;

        return $this;
    }

    public function getIntegrationsSlug(): ?string
    {
        return $this->evaluate($this->integrationsSlug);
    }
}
