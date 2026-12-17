<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Schemas;

use Closure;
use Exception;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;

final class SectionForm
{
    /** @var array<int, Closure(array<int, mixed>): array<int, mixed>> */
    private static array $schemaExtensions = [];

    /**
     * Register a callback that can append to or modify the section form schema.
     * Applies to both the create and edit section modals. Register once
     * (e.g. from a service provider); extensions persist until flushed.
     *
     * @param  Closure(array<int, mixed>): array<int, mixed>  $callback
     */
    public static function extendSchemaUsing(Closure $callback): void
    {
        self::$schemaExtensions[] = $callback;
    }

    /**
     * Clear all registered schema extensions. Primarily for testing.
     */
    public static function flushSchemaExtensions(): void
    {
        self::$schemaExtensions = [];
    }

    /** @return array<int, mixed>
     * @throws Exception
     */
    public static function schema(): array
    {
        $schema = [
            Grid::make(2)->schema([
                TextInput::make('name')
                    ->label(__('filaforms::admin.sections.section_name'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->label(__('filaforms::admin.sections.description'))
                    ->rows(2)
                    ->columnSpanFull(),
            ]),
        ];

        foreach (self::$schemaExtensions as $extension) {
            $schema = $extension($schema);
        }

        return $schema;
    }
}
