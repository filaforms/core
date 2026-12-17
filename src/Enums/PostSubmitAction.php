<?php

declare(strict_types=1);

namespace FilaForms\Core\Enums;

use Filament\Support\Contracts\HasLabel;

enum PostSubmitAction: string implements HasLabel
{
    case ShowMessage = 'show_message';
    case Redirect = 'redirect';

    public function getLabel(): string
    {
        return match ($this) {
            self::ShowMessage => __('filaforms::enums.post_submit_action.show_message.label'),
            self::Redirect => __('filaforms::enums.post_submit_action.redirect.label'),
        };
    }
}
