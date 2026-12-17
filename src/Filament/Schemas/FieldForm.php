<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Schemas;

use Closure;
use Exception;
use FilaForms\Core\Enums\FieldTypeCapability;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Filament\Schemas\Components\FieldTypeSelector;
use FilaForms\Core\Filament\Schemas\Components\ValidationRulesComponent;
use FilaForms\Core\Filament\Schemas\Components\VisibilityConditionsComponent;
use FilaForms\Core\Services\FieldTypeManager;
use FilaForms\Core\Support\Features;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * World-class FilaForms FieldForm using our own architecture
 * with Custom Fields integration only through FieldTypeManager service layer
 */
class FieldForm
{
    /**
     * @return array<int, Component>
     *
     * @throws Exception
     */
    public static function schema(): array
    {
        return [
            Tabs::make()
                ->tabs([
                    // ===== GENERAL TAB =====
                    Tab::make(__('filaforms::admin.field_form.tabs.general'))
                        ->columns(2)
                        ->schema([
                            // Hidden field to preserve ID during editing
                            Hidden::make('id'),

                            // Core field information
                            TextInput::make('label')
                                ->label(__('filaforms::admin.field_form.field_label.label'))
                                ->required()
                                ->maxLength(255),

                            // Field type selector using enhanced component with icons
                            FieldTypeSelector::make('type')
                                ->label(__('filaforms::admin.field_form.field_type.label'))
                                ->required()
                                ->live()
                                ->default('text')
                                ->disabled(fn (Get $get): bool => Features::enabled(FilaFormsFeature::FIELD_TYPE_LOCK) && filled($get('id')))
                                ->hintIcon(
                                    fn (Get $get): ?Heroicon => Features::enabled(FilaFormsFeature::FIELD_TYPE_LOCK) && filled($get('id')) ? Heroicon::InformationCircle : null,
                                    tooltip: fn (Get $get): ?string => Features::enabled(FilaFormsFeature::FIELD_TYPE_LOCK) && filled($get('id')) ? __('filaforms::admin.field_form.field_type.locked_help') : null,
                                )
                                ->afterStateUpdated(function (string $state, Set $set): void {
                                    $fieldTypeData = app(FieldTypeManager::class)->get($state);

                                    if ($fieldTypeData?->onFieldTypeSelected) {
                                        ($fieldTypeData->onFieldTypeSelected)($set);
                                    }

                                    // Clear the canonical default + every virtual editor input.
                                    // Filament's afterStateHydrated only fires once at form mount, not when
                                    // visibility flips, so each virtual input must be reset explicitly.
                                    $set('default', null);
                                    $set('_default_single_option', null);
                                    $set('_default_multi_option', []);
                                    $set('_default_text', null);
                                    $set('_default_numeric', null);
                                    $set('_default_date', null);
                                    $set('_default_datetime', null);
                                    $set('_default_boolean', false);
                                    $set('_default_tags', []);
                                }),

                            TextInput::make('placeholder')
                                ->label(__('filaforms::admin.field_form.placeholder_text.label'))
                                ->placeholder(__('filaforms::admin.field_form.placeholder_text.placeholder'))
                                ->maxLength(255)
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => self::supportsCapability($get('type'), FieldTypeCapability::PLACEHOLDER)),

                            Textarea::make('description')
                                ->label(__('filaforms::admin.field_form.description_help.label'))
                                ->placeholder(__('filaforms::admin.field_form.description_help.placeholder'))
                                ->rows(1)
                                ->maxLength(500)
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => self::supportsCapability($get('type'), FieldTypeCapability::DESCRIPTION)),

                            // Field Type Specific Settings (Polymorphic)
                            Fieldset::make(__('filaforms::admin.field_form.field_settings.heading'))
                                ->columnSpanFull()
                                ->columns(2)
                                ->visible(fn (Get $get): bool => self::supportsCapability($get('type'), FieldTypeCapability::SETTINGS))
                                ->schema(fn (Get $get): array => $get('type') ? self::getFieldTypeSettings($get('type')) : []),

                            // ===== DEFAULT VALUE (inline, no wrapper) =====
                            //
                            // The canonical storage shape for `default` is `?array<int, string>`. The
                            // eight virtual inputs below share that one logical default but each Filament
                            // input expects a different shape (Select wants a scalar, Toggle a bool, etc.).
                            // Pointing several components at the same `default` state path collides because
                            // each component runs its own default state cast over the shared raw state on
                            // hydration. To avoid that, the canonical array lives on a Hidden field and
                            // each visible input uses a distinct virtual state path with `dehydrated(false)`.
                            // Inputs read from and write to the canonical `default` via
                            // afterStateHydrated/afterStateUpdated.
                            //
                            // Placed directly above the Options repeater so admins reading the modal
                            // top-down see the default they're about to set before the option list.
                            // Per-input `visible()` predicates only allow types that support
                            // DEFAULT_VALUE, so an extra capability guard wrapper would be redundant.
                            Hidden::make('default'),

                            Select::make('_default_single_option')
                                ->label(__('filaforms::admin.field_form.default_value.label'))
                                ->helperText(__('filaforms::admin.field_form.default_value.help'))
                                ->columnSpanFull()
                                ->options(fn (Get $get): array => self::buildDefaultValueOptions($get('options')))
                                ->visible(fn (Get $get): bool => in_array($get('type'), ['select', 'radio', 'toggle-buttons'], true))
                                ->dehydrated(false)
                                ->afterStateHydrated(fn (Set $set, Get $get): mixed => $set('_default_single_option', self::firstDefault($get('default'))))
                                ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('default', $state === null ? null : [$state])),

                            Select::make('_default_multi_option')
                                ->label(__('filaforms::admin.field_form.default_value.label'))
                                ->helperText(__('filaforms::admin.field_form.default_value.help'))
                                ->columnSpanFull()
                                ->multiple()
                                ->options(fn (Get $get): array => self::buildDefaultValueOptions($get('options')))
                                ->visible(fn (Get $get): bool => in_array($get('type'), ['multi-select', 'checkbox-list'], true))
                                ->dehydrated(false)
                                ->afterStateHydrated(fn (Set $set, Get $get): mixed => $set('_default_multi_option', $get('default') ?? []))
                                ->afterStateUpdated(fn (Set $set, ?array $state): mixed => $set('default', $state === null || $state === [] ? null : array_values($state))),

                            TextInput::make('_default_text')
                                ->label(__('filaforms::admin.field_form.default_value.label'))
                                ->helperText(__('filaforms::admin.field_form.default_value.help'))
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => in_array($get('type'), ['text', 'email', 'phone', 'textarea', 'color-picker', 'markdown-editor', 'rich-editor'], true))
                                ->dehydrated(false)
                                ->afterStateHydrated(fn (Set $set, Get $get): mixed => $set('_default_text', self::firstDefault($get('default'))))
                                ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('default', $state === null || $state === '' ? null : [$state])),

                            TextInput::make('_default_numeric')
                                ->label(__('filaforms::admin.field_form.default_value.label'))
                                ->helperText(__('filaforms::admin.field_form.default_value.help'))
                                ->columnSpanFull()
                                ->numeric()
                                ->visible(fn (Get $get): bool => in_array($get('type'), ['number', 'currency'], true))
                                ->dehydrated(false)
                                ->afterStateHydrated(fn (Set $set, Get $get): mixed => $set('_default_numeric', self::firstDefault($get('default'))))
                                ->afterStateUpdated(fn (Set $set, mixed $state): mixed => $set('default', $state === null || $state === '' ? null : [(string) $state])),

                            DatePicker::make('_default_date')
                                ->label(__('filaforms::admin.field_form.default_value.label'))
                                ->helperText(__('filaforms::admin.field_form.default_value.help'))
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => $get('type') === 'date')
                                ->dehydrated(false)
                                ->afterStateHydrated(fn (Set $set, Get $get): mixed => $set('_default_date', self::firstDefault($get('default'))))
                                ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('default', $state === null ? null : [$state])),

                            DateTimePicker::make('_default_datetime')
                                ->label(__('filaforms::admin.field_form.default_value.label'))
                                ->helperText(__('filaforms::admin.field_form.default_value.help'))
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => $get('type') === 'date-time')
                                ->dehydrated(false)
                                ->afterStateHydrated(fn (Set $set, Get $get): mixed => $set('_default_datetime', self::firstDefault($get('default'))))
                                ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('default', $state === null ? null : [$state])),

                            Toggle::make('_default_boolean')
                                ->label(__('filaforms::admin.field_form.default_value.label'))
                                ->helperText(__('filaforms::admin.field_form.default_value.help'))
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => in_array($get('type'), ['checkbox', 'toggle'], true))
                                ->dehydrated(false)
                                ->afterStateHydrated(fn (Set $set, Get $get): mixed => $set('_default_boolean', self::firstDefault($get('default')) === '1'))
                                ->afterStateUpdated(fn (Set $set, bool $state): mixed => $set('default', [$state ? '1' : '0'])),

                            TagsInput::make('_default_tags')
                                ->label(__('filaforms::admin.field_form.default_value.label'))
                                ->helperText(__('filaforms::admin.field_form.default_value.help'))
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => $get('type') === 'tags-input')
                                ->dehydrated(false)
                                ->afterStateHydrated(fn (Set $set, Get $get): mixed => $set('_default_tags', $get('default') ?? []))
                                ->afterStateUpdated(fn (Set $set, ?array $state): mixed => $set('default', $state === null || $state === [] ? null : array_values($state))),

                            // Options for choice fields (not for line-items)
                            Repeater::make('options')
                                ->table([
                                    TableColumn::make((string) __('filaforms::admin.field_form.field_options.table_columns.color'))
                                        ->width('150px')
                                        ->hiddenHeaderLabel(),
                                    TableColumn::make((string) __('filaforms::admin.field_form.field_options.table_columns.value'))
                                        ->hiddenHeaderLabel(),
                                ])
                                ->schema([
                                    ColorPicker::make('color')
                                        ->columnSpan(3)
                                        ->hexColor()
                                        ->visible(fn (Get $get): bool => (bool) $get('../../settings.enable_option_colors')),
                                    TextInput::make('value')
                                        ->columnSpan(9)
                                        ->placeholder(__('filaforms::admin.field_form.field_options.option_value_placeholder'))
                                        ->distinct()
                                        ->live(debounce: 500)
                                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                            // Skip if empty value
                                            if (in_array($state, [null, '', '0'], true)) {
                                                return;
                                            }

                                            $options = collect($get('../../options') ?? []);

                                            // Auto-add empty option if all existing options have values
                                            if ($options->isNotEmpty() && ! $options->contains(fn (array $option): bool => empty($option['value']))) {
                                                // The new row MUST be keyed by a UUID string. An integer key (what
                                                // Collection::push() would produce) survives until the admin drags a
                                                // row: Filament's reorder action rebuilds the state as
                                                // `[...array_flip($newKeyOrder), ...$rawState]`, and PHP renumbers
                                                // integer keys inside a spread, so the flipped position indices leak
                                                // into the repeater state as bare integers standing in for option rows.
                                                $optionsWithNewRow = $options->all();
                                                $optionsWithNewRow[(string) Str::uuid()] = ['value' => '', 'color' => null];

                                                $set('../../options', $optionsWithNewRow);
                                            }
                                        }),
                                ])
                                ->columns(12)
                                ->columnSpanFull()
                                ->hiddenLabel()
                                ->defaultItems(1)
                                ->addActionLabel(__('filaforms::admin.field_form.field_options.add_option'))
                                ->label(__('filaforms::admin.field_form.field_options.label'))
                                ->visible(fn (Get $get): bool => $get('type') !== 'line-items' && self::supportsCapability($get('type'), FieldTypeCapability::OPTIONS))
                                ->reorderable()
                                ->rule(function (Get $get): ?Closure {
                                    if (! self::fieldRequiresOptions($get('type'))) {
                                        return null;
                                    }

                                    return function (string $attribute, ?array $value, Closure $fail): void {
                                        $hasFilledOption = collect($value ?? [])
                                            ->filter(fn (array $option): bool => filled(trim($option['value'] ?? '')))
                                            ->isNotEmpty();

                                        if (! $hasFilledOption) {
                                            $fail(__('filaforms::admin.validation.at_least_one_option_required'));
                                        }
                                    };
                                })
                                ->mutateDehydratedStateUsing(fn (?array $state): array => collect($state ?? [])
                                    ->filter(fn (array $option): bool => filled(trim($option['value'] ?? '')))
                                    ->values()
                                    ->toArray()
                                ),
                        ]),

                    // ===== VALIDATION TAB =====
                    Tab::make(__('filaforms::admin.field_form.tabs.validation'))
                        ->visible(fn (Get $get): bool => self::supportsCapability($get('type'), FieldTypeCapability::VALIDATION))
                        ->schema([
                            ValidationRulesComponent::make(),
                        ]),

                    // ===== VISIBILITY TAB =====
                    Tab::make(__('filaforms::admin.field_form.tabs.visibility'))
                        ->visible(fn (Get $get): bool => filled($get('type')))
                        ->schema([
                            VisibilityConditionsComponent::make(),
                        ]),
                ])
                ->columnSpanFull()
                ->contained(false),
        ];
    }

    /**
     * Build the option list for the default-value Select from the raw repeater state.
     *
     * The "options" Repeater can briefly contain rows with null/empty values right after
     * "Add Option" is clicked but before the user types. Those rows MUST be filtered out
     * before being passed to a Select, otherwise Filament's view layer will receive a
     * null label and throw a TypeError in CanDisableOptions::isOptionDisabled().
     *
     * @return array<string, string>
     */
    private static function buildDefaultValueOptions(mixed $options): array
    {
        return collect(is_array($options) ? $options : [])
            ->filter(fn (mixed $opt): bool => is_array($opt) && filled($opt['value'] ?? null))
            ->mapWithKeys(fn (array $opt): array => [
                (string) $opt['value'] => (string) ($opt['label'] ?? $opt['value']),
            ])
            ->all();
    }

    /**
     * Extract the first scalar default from the canonical array storage.
     */
    private static function firstDefault(mixed $default): ?string
    {
        if (! is_array($default)) {
            return null;
        }

        $value = $default[0] ?? null;

        return $value === null ? null : (string) $value;
    }

    /**
     * Check if field type supports color options
     * Only select and multi_select properly support custom hex colors
     */
    private static function supportsColorOptions(?string $fieldType): bool
    {
        // Match custom-fields behavior: only select and multi-select support hex colors
        // Other fields like toggle-buttons only support Filament color names (not hex)
        return in_array($fieldType, ['select', 'multi-select'], true);
    }

    /**
     * Check if field type requires options to be defined
     */
    private static function fieldRequiresOptions(?string $fieldType): bool
    {
        if (in_array($fieldType, [null, '', '0'], true)) {
            return false;
        }

        $fieldTypeManager = app(FieldTypeManager::class);

        // Choice fields that accept arbitrary values don't require predefined options
        if ($fieldTypeManager->typeSupports($fieldType, 'acceptsArbitraryValues')) {
            return false;
        }

        // All other choice fields require predefined options
        return $fieldTypeManager->typeSupports($fieldType, 'options');
    }

    /**
     * Check if field type supports a specific capability
     */
    private static function supportsCapability(?string $fieldType, FieldTypeCapability $capability): bool
    {
        if (in_array($fieldType, [null, '', '0'], true)) {
            return false;
        }

        $fieldTypeManager = app(FieldTypeManager::class);

        return $fieldTypeManager->supportsCapability($fieldType, $capability->value);
    }

    /**
     * Get field type specific settings components (Single Source of Truth)
     */
    private static function getFieldTypeSettings(string $fieldType): array
    {
        $fieldTypeManager = app(FieldTypeManager::class);
        $fieldTypeData = $fieldTypeManager->get($fieldType);

        if (! $fieldTypeData || ! $fieldTypeData->settingsSchema) {
            return self::getGenericFieldSettings($fieldType);
        }

        $settingsSchema = $fieldTypeData->settingsSchema;

        return is_callable($settingsSchema) ? $settingsSchema() : [];
    }

    /**
     * Get generic field settings for simple field types
     */
    private static function getGenericFieldSettings(string $fieldType): array
    {
        return [
            Toggle::make('settings.enable_option_colors')
                ->label(__('filaforms::admin.field_form.enable_option_colors.label'))
                ->helperText(__('filaforms::admin.field_form.enable_option_colors.help'))
                ->visible(fn (): bool => self::supportsColorOptions($fieldType))
                ->live()
                ->default(false),
        ];
    }
}
