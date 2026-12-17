<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Schema;

use FilaForms\Core\Data\Fields\FormFieldData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;

class FormSchemaData extends Data
{
    public function __construct(
        /** @var DataCollection<int, FormSectionData> */
        #[DataCollectionOf(FormSectionData::class)]
        public DataCollection $sections = new DataCollection(FormSectionData::class, []),
        /** @var array<string, mixed> */
        public array $settings = [],
        public string $version = '1.0',
    ) {}

    /** @return DataCollection<int, FormSectionData> */
    public function getActiveSections(): DataCollection
    {
        $activeSections = $this->sections->toCollection()->filter(fn (FormSectionData $section): bool => $section->active);

        return new DataCollection(FormSectionData::class, $activeSections->values()->toArray());
    }

    /** @return DataCollection<int, FormFieldData> */
    public function getAllFields(): DataCollection
    {
        $allFields = new DataCollection(FormFieldData::class, []);

        foreach ($this->getActiveSections() as $section) {
            $allFields = $allFields->merge($section->getActiveFields());
        }

        return $allFields;
    }

    public static function createEmpty(): self
    {
        return new self;
    }

    public function with(): array
    {
        return [
            'total_sections_count' => $this->sections->count(),
            'active_sections_count' => $this->getActiveSections()->count(),
            'total_fields_count' => $this->getAllFields()->count(),
            'active_fields_count' => $this->getAllFields()->toCollection()->where('active', true)->count(),
            'has_inactive_content' => $this->hasInactiveContent(),
        ];
    }

    public function hasInactiveContent(): bool
    {
        if ($this->sections->toCollection()->contains(fn (FormSectionData $section): bool => ! $section->active)) {
            return true;
        }

        return $this->getAllFields()->toCollection()->contains(fn (FormFieldData $field): bool => ! $field->active);
    }
}
