<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Casts;

use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Custom cast for RichEditor fields that may return either string or JSON array
 *
 * When RichEditor is configured with ->json(), it returns an array (Tiptap JSON format)
 * Otherwise, it returns a string (HTML)
 *
 * This cast handles both formats gracefully
 */
class RichEditorCast implements Cast
{
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): mixed
    {
        // Handle null values
        if ($value === null) {
            return null;
        }

        // If it's already a string, return as-is
        if (is_string($value)) {
            return $value;
        }

        // If it's an array (from RichEditor->json()), convert to JSON string
        if (is_array($value)) {
            return json_encode($value);
        }

        // Fallback: convert to string
        return (string) $value;
    }
}
