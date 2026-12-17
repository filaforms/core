<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Fields;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class ListItemsFieldTypeSettingsData extends Data
{
    public function __construct(
        public array $nestedFields = [],
        public ?int $minItems = 0,
        public ?int $maxItems = 10,
        public ?string $template = null,
        public ?bool $autoCalculate = true,
        public ?bool $allowReorder = true,
        public ?bool $showNumbers = false,
    ) {}
}
