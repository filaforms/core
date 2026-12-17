<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Fields;

use Closure;
use FilaForms\Core\Enums\FieldDataType;
use Spatie\LaravelData\Data;
use Stringable;

final class FieldTypeData extends Data implements Stringable
{
    public function __construct(
        public string $key,
        public string $label,
        public string $icon,
        public int $priority,
        public FieldDataType $dataType,
        public string|Closure|null $tableColumn,
        public string|Closure|null $tableFilter,
        public string|Closure|null $formComponent,
        public string|Closure|null $infolistEntry,
        public bool $searchable = false,
        public bool $sortable = false,
        public bool $filterable = false,
        public bool $encryptable = false,
        public bool $withoutUserOptions = false,
        public bool $acceptsArbitraryValues = false,
        public array $validationRules = [],
        public ?string $settingsDataClass = null,
        public string|Closure|null $settingsSchema = null,
        public ?string $postSubmissionComponent = null,
        public array $scripts = [],
        public ?Closure $onFieldTypeSelected = null,
        /** @var array<int, string> */
        public array $eagerLoad = [],
        public ?string $exclusiveGroup = null,
    ) {}

    public function canDuplicate(): bool
    {
        return $this->exclusiveGroup === null;
    }

    public function __toString(): string
    {
        return $this->key;
    }
}
