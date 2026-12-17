<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Fields;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Data;

class FormFieldOptionData extends Data
{
    public function __construct(
        #[Required, StringType, Max(255)]
        public string $value,

        #[StringType, Max(255)]
        public ?string $label = null,

        #[StringType, Max(7)]
        public ?string $color = null,

        #[Min(0)]
        public int $sortOrder = 0,
    ) {}

    /**
     * Get label, falling back to value if not set
     */
    public function getLabel(): string
    {
        return $this->label ?? $this->value;
    }
}
