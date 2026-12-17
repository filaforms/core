<?php

declare(strict_types=1);

namespace FilaForms\Core\Forms\Components;

use Filament\Forms\Components\TagsInput;

class CopyableTagsInput extends TagsInput
{
    protected string $view = 'filaforms::forms.components.copyable-tags-input';

    protected bool $copyable = true;

    public function copyable(bool $copyable = true): static
    {
        $this->copyable = $copyable;

        return $this;
    }

    public function isCopyable(): bool
    {
        return $this->copyable;
    }
}
