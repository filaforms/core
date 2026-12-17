<?php

declare(strict_types=1);

namespace FilaForms\Core\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Layout modes for form field labels
 */
enum FormLayout: string implements HasLabel
{
    case Stacked = 'stacked';
    case Horizontal = 'horizontal';

    public function getLabel(): string
    {
        return match ($this) {
            self::Stacked => __('filaforms::enums.form_layout.stacked'),
            self::Horizontal => __('filaforms::enums.form_layout.horizontal'),
        };
    }
}
