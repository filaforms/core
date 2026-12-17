<?php

declare(strict_types=1);

namespace FilaForms\Core\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * Display modes for public forms
 */
enum DisplayMode: string implements HasIcon, HasLabel
{
    case SIMPLE = 'simple';
    case WIZARD = 'wizard';

    public function getLabel(): string
    {
        return match ($this) {
            self::SIMPLE => __('filaforms::enums.display_mode.simple.label'),
            self::WIZARD => __('filaforms::enums.display_mode.wizard.label'),
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::SIMPLE => __('filaforms::enums.display_mode.simple.description'),
            self::WIZARD => __('filaforms::enums.display_mode.wizard.description'),
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::SIMPLE => 'heroicon-o-document-text',
            self::WIZARD => 'heroicon-o-numbered-list',
        };
    }
}
