<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Schema;

use FilaForms\Core\Data\Fields\FormFieldData;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

class FormSectionData extends Data
{
    public function __construct(
        public string $name,
        public string $code,
        public ?string $description = null,
        /** @var array<string, mixed> */
        public array $settings = [],
        public int $sortOrder = 0,
        public bool $active = true,
        /** @var DataCollection<int, FormFieldData> */
        #[DataCollectionOf(FormFieldData::class)]
        public DataCollection $fields = new DataCollection(FormFieldData::class, []),
        public string $id = '',
    ) {
        if ($this->id === '' || $this->id === '0') {
            $this->id = Str::ulid()->toString();
        }
    }

    /** @return DataCollection<int, FormFieldData> */
    public function getActiveFields(): DataCollection
    {
        $activeFields = $this->fields->toCollection()->filter(fn (FormFieldData $field): bool => $field->active);

        return new DataCollection(FormFieldData::class, $activeFields->values()->toArray());
    }

    public function getFieldsCount(): int
    {
        return $this->fields->count();
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function with(): array
    {
        return [
            'active_fields_count' => $this->getActiveFields()->count(),
            'total_fields_count' => $this->fields->count(),
            'has_required_fields' => $this->fields->toCollection()->contains(fn (FormFieldData $field): bool => $field->isRequired()),
            'has_inactive_fields' => $this->fields->toCollection()->contains(fn (FormFieldData $field): bool => ! $field->active),
        ];
    }
}
