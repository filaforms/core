<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Resources\FormResource\Schemas;

use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Services\ComponentFactory;
use Filament\Schemas\Components\Section;

/**
 * Builds dynamic infolist field sections from a form's schema definition.
 *
 * Shared by the slide-over modal (ViewFormSubmissionAction) and the
 * dedicated submission detail page to avoid duplicating field rendering logic.
 */
final class SubmissionSchemaBuilder
{
    /** @var array<string, array<int, Section>> */
    private static array $cache = [];

    /**
     * Build field sections for a form's submission display.
     *
     * Returns only dynamic field sections — does NOT include
     * submitted-by/submitted-at metadata entries.
     *
     * @return array<int, Section>
     */
    public static function buildFieldSchema(Form $form): array
    {
        $cacheKey = (string) $form->id;

        if (isset(self::$cache[$cacheKey])) {
            return self::$cache[$cacheKey];
        }

        $componentFactory = app(ComponentFactory::class);
        $formSchema = $form->getFormSchema();
        $sections = [];

        foreach ($formSchema->sections as $section) {
            $sectionEntries = [];

            foreach ($section->getActiveFields() as $field) {
                $entry = $componentFactory->createInfolistEntry($field);

                if ($entry === null) {
                    continue;
                }

                if (! $componentFactory->hasCustomInfolistEntry($field->type)) {
                    $entry->state(function (FormSubmission $record) use ($field) {
                        $data = data_get($record->data, 'custom_fields.'.$field->code);

                        if ($field->type === 'line-items' && is_array($data)) {
                            return array_values($data);
                        }

                        return $data;
                    });
                }

                $sectionEntries[] = $entry;
            }

            if ($sectionEntries !== []) {
                $sections[] = Section::make($section->name)
                    ->schema($sectionEntries);
            }
        }

        self::$cache[$cacheKey] = $sections;

        return $sections;
    }

    /**
     * Clear the schema cache (for testing)
     */
    public static function clearCache(): void
    {
        self::$cache = [];
    }
}
