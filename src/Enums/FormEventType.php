<?php

declare(strict_types=1);

namespace FilaForms\Core\Enums;

enum FormEventType: string
{
    case VIEW = 'view';
    case START = 'start';
    case SUBMIT = 'submit';

    public function label(): string
    {
        return match ($this) {
            self::VIEW => (string) __('filaforms::enums.form_event_type.view'),
            self::START => (string) __('filaforms::enums.form_event_type.start'),
            self::SUBMIT => (string) __('filaforms::enums.form_event_type.submit'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::VIEW => 'heroicon-o-eye',
            self::START => 'heroicon-o-play',
            self::SUBMIT => 'heroicon-o-check-circle',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::VIEW => 'gray',
            self::START => 'warning',
            self::SUBMIT => 'success',
        };
    }
}
