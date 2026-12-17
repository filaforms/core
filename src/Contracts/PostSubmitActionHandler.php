<?php

declare(strict_types=1);

namespace FilaForms\Core\Contracts;

use FilaForms\Core\Data\Experience\FormExperienceData;
use Filament\Schemas\Components\Component;

interface PostSubmitActionHandler
{
    public function key(): string;

    public function label(): string;

    /** @return array<int, Component> */
    public function formSchema(): array;

    public function resolveRedirectUrl(FormExperienceData $experience): ?string;
}
