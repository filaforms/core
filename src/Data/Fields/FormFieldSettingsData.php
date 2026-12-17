<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Fields;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class FormFieldSettingsData extends Data
{
    public function __construct(
        public bool $visibleInList = true,
        public ?bool $listToggleableHidden = null,
        public bool $visibleInView = true,
        public bool $encrypted = false,
        public bool $enableOptionColors = false,
        public array $additional = [],
    ) {}
}
