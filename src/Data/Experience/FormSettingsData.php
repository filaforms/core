<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Experience;

// FormExperienceData is in the same namespace now
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Form settings container for user experience configuration
 * Contains only experience settings - notifications are separate
 */
#[MapName(SnakeCaseMapper::class)]
class FormSettingsData extends Data
{
    public function __construct(
        public ?FormExperienceData $experience = null,
    ) {
        $this->experience = $experience ?? FormExperienceData::createDefault();
    }

    public static function createDefault(): self
    {
        return new self(
            experience: FormExperienceData::createDefault(),
        );
    }
}
