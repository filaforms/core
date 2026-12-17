<?php

declare(strict_types=1);

namespace FilaForms\Core\FieldTypes\Definitions;

use FilaForms\Core\Contracts\FieldTypeCapabilities;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\ListItemsFieldTypeSettingsData;
use FilaForms\Core\Enums\FieldTypeCapability;
use FilaForms\Core\Enums\ValidationRule;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Arr;

/**
 * Line Items field type for business forms
 * Perfect for invoices, orders, quotes, and any master-detail pattern
 */
class LineItemsFieldType extends BaseFieldType implements FieldTypeCapabilities
{
    public function configure(): FieldSchema
    {
        return FieldSchema::multiChoice()
            ->key('line-items')
            ->label(__('filaforms::admin.line_items.label'))
            ->icon('heroicon-o-list-bullet')
            ->priority(400)
            ->availableValidationRules([
                ValidationRule::REQUIRED,
                ValidationRule::ARRAY,
                ValidationRule::MIN,
                ValidationRule::MAX,
            ])
            ->onFieldTypeSelected(function (Set $set): void {
                $set('settings.additional.template', 'invoice_items');
            })
            ->formComponent(function (FormFieldData $field): Repeater {
                // Get template or custom nested fields with safe defaults
                $additionalSettings = ListItemsFieldTypeSettingsData::from($field->settings->additional ?? []);

                // Ensure we have a valid template, default to invoice_items
                $template = in_array($additionalSettings->template, [null, '', '0'], true) ? 'invoice_items' : $additionalSettings->template;

                $nestedFields = $additionalSettings->nestedFields === []
                    ? $this->getTemplateFields($template)
                    : $additionalSettings->nestedFields;

                // Determine if we should use table layout for better UX
                $useTableLayout = $this->shouldUseTableLayout($nestedFields, $additionalSettings->template);

                $repeater = Repeater::make('custom_fields.'.$field->code)
                    ->label($field->label)
                    ->schema($this->buildNestedSchema($nestedFields, $additionalSettings->template))
                    ->addActionLabel(__('filaforms::admin.line_items.add_line_item'))
                    ->reorderable($additionalSettings->allowReorder ?? true)
                    ->collapsible()
                    ->defaultItems(0)
                    ->minItems($additionalSettings->minItems ?? 1)
                    ->maxItems($additionalSettings->maxItems ?? 25)
                    ->columnSpanFull();

                // Apply table layout for business-focused templates
                if ($useTableLayout) {
                    $repeater->table($this->buildTableColumns($nestedFields));
                } else {
                    $repeater->columns($this->calculateColumns($nestedFields));
                }

                return $repeater;
            })
            ->tableColumn(function (FormFieldData $field): TextColumn {
                return TextColumn::make($field->code)
                    ->label($field->label)
                    ->formatStateUsing(function (mixed $state): string {
                        if (! is_array($state) || $state === []) {
                            return __('filaforms::admin.line_items.table_column_no_items');
                        }

                        $first = Arr::first($state);

                        return str($first)->limit(10, '...')->toString();
                    })
                    ->searchable(false)
                    ->sortable(false);
            })
            ->infolistEntry(function (FormFieldData $field): RepeatableEntry {
                $additionalSettings = ListItemsFieldTypeSettingsData::from($field->settings->additional ?? []);

                // Ensure we have a valid template, default to invoice_items
                $template = in_array($additionalSettings->template, [null, '', '0'], true) ? 'invoice_items' : $additionalSettings->template;

                $nestedFields = $additionalSettings->nestedFields === []
                    ? $this->getTemplateFields($template)
                    : $additionalSettings->nestedFields;

                $schema = [];
                foreach ($nestedFields as $fieldConfig) {
                    // Ensure we have at least a key and type, generate key from label if missing
                    $key = $fieldConfig['key'] ?? str($fieldConfig['label'] ?? 'field')->slug('_')->lower()->toString();
                    $type = $fieldConfig['type'] ?? 'text';
                    $label = $fieldConfig['label'] ?? (string) __('filaforms::admin.line_items.fallback_field_label');

                    $entry = match ($type) {
                        'currency', 'calculated' => TextEntry::make($key)
                            ->label($label)
                            ->money('usd'),
                        'number' => TextEntry::make($key)
                            ->label($label)
                            ->numeric(),
                        'email' => TextEntry::make($key)
                            ->label($label)
                            ->copyable(),
                        'date' => TextEntry::make($key)
                            ->label($label)
                            ->date(),
                        default => TextEntry::make($key)
                            ->label($label),
                    };
                    $schema[] = $entry;
                }

                return RepeatableEntry::make($field->code)
                    ->label($field->label)
                    ->schema($schema)
                    ->columns(min(count($schema), 4));
            })
            ->withSettings(ListItemsFieldTypeSettingsData::class, function (): array {
                return [
                    // Template Selection
                    Select::make('settings.additional.template')
                        ->required()
                        ->label(__('filaforms::admin.line_items.template.label'))
                        ->helperText(__('filaforms::admin.line_items.template.help'))
                        ->options($this->getTemplateOptions())
                        ->default('invoice_items')
                        ->searchable()
                        ->live()
                        ->columnSpanFull()
                        ->afterStateHydrated(function (Set $set, Get $get, mixed $state): void {
                            // Robust initialization for new line-items fields
                            // Handle both null (missing key) and empty string cases
                            if ((empty($state)) && empty($get('id'))) {
                                // Ensure the default template is set
                                $set('settings.additional.template', 'invoice_items');
                                $set('settings.additional.nested_fields', self::getTemplateFields('invoice_items'));
                            }
                        })
                        ->dehydrated(fn (mixed $state): bool => filled($state)) // Only dehydrate if has value
                        ->afterStateUpdated(function (Set $set, Get $get, mixed $state): void {
                            if ($state !== 'custom') {
                                $set('settings.additional.nested_fields', self::getTemplateFields($state));
                            }
                        }),

                    // Min/Max Items
                    TextInput::make('settings.additional.min_items')
                        ->label(__('filaforms::admin.line_items.min_items.label'))
                        ->helperText(__('filaforms::admin.line_items.min_items.help'))
                        ->numeric()
                        ->default(1)
                        ->minValue(0),

                    TextInput::make('settings.additional.max_items')
                        ->label(__('filaforms::admin.line_items.max_items.label'))
                        ->helperText(__('filaforms::admin.line_items.max_items.help'))
                        ->numeric()
                        ->default(25)
                        ->minValue(1),

                    // Custom Field Builder (Advanced)
                    Repeater::make('settings.additional.nested_fields')
                        ->label(__('filaforms::admin.line_items.custom_fields.label'))
                        ->helperText(__('filaforms::admin.line_items.custom_fields.help'))
                        ->visible(fn (Get $get): bool => $get('settings.additional.template') === 'custom')
                        ->schema(self::getNestedFieldSchema())
                        ->addActionLabel(__('filaforms::admin.line_items.custom_fields.add_field'))
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(0)
                        ->columnSpanFull(),
                ];
            });
    }

    /**
     * Build the nested schema from field configuration with enhanced components
     */
    private function buildNestedSchema(array $nestedFields, ?string $template): array
    {
        $schema = [];

        foreach ($nestedFields as $fieldConfig) {
            // Ensure we have at least a key and type, generate key from label if missing
            $key = $fieldConfig['key'] ?? str($fieldConfig['label'] ?? 'field')->slug('_')->lower()->toString();
            $type = $fieldConfig['type'] ?? 'text';
            $label = $fieldConfig['label'] ?? (string) __('filaforms::admin.line_items.fallback_field_label');

            $component = match ($type) {
                'text' => TextInput::make($key)
                    ->label($label)
                    ->placeholder($fieldConfig['placeholder'] ?? null)
                    ->maxLength(255),

                'number' => $this->buildNumberField(['key' => $key, 'label' => $label] + $fieldConfig, $template),
                'currency' => $this->buildCurrencyField(['key' => $key, 'label' => $label] + $fieldConfig, $template),
                'calculated' => $this->buildCalculatedField(['key' => $key, 'label' => $label] + $fieldConfig),

                'email' => TextInput::make($key)
                    ->label($label)
                    ->email()
                    ->placeholder($fieldConfig['placeholder'] ?? 'user@example.com'),

                'date' => TextInput::make($key)
                    ->label($label)
                    ->type('date'),

                'select' => Select::make($key)
                    ->label($label)
                    ->options($this->buildSelectOptions($fieldConfig))
                    ->placeholder(__('filaforms::admin.line_items.select_placeholder')),

                default => TextInput::make($key)
                    ->label($label)
            };

            // Apply common field settings
            if ($fieldConfig['required'] ?? false) {
                $component->required();
            }

            if ($fieldConfig['readonly'] ?? false) {
                $component->disabled();
            }

            $schema[] = $component;
        }

        return $schema;
    }

    /**
     * Build number field with automatic calculations for business templates
     */
    private function buildNumberField(array $fieldConfig, ?string $template): TextInput
    {
        $component = TextInput::make($fieldConfig['key'])
            ->label($fieldConfig['label'])
            ->numeric()
            ->minValue($fieldConfig['min'] ?? 0)
            ->step($fieldConfig['step'] ?? 1);

        // Add calculations for quantity field in business templates
        if ($this->isBusinessTemplate($template) && $fieldConfig['key'] === 'quantity') {
            $component->live(onBlur: true)
                ->afterStateUpdated(function (mixed $state, Set $set, Get $get): void {
                    if ($get('unit_price')) {
                        $this->calculateTotal($state, $get('unit_price'), $set);
                    }
                });
        }

        return $component;
    }

    /**
     * Build currency field with automatic calculations for business templates
     */
    private function buildCurrencyField(array $fieldConfig, ?string $template): TextInput
    {
        $component = TextInput::make($fieldConfig['key'])
            ->label($fieldConfig['label'])
            ->numeric()
            ->prefix('$')
            ->step(0.01);

        // Add calculations for unit_price field in business templates
        if ($this->isBusinessTemplate($template) && $fieldConfig['key'] === 'unit_price') {
            $component->live(onBlur: true)
                ->afterStateUpdated(function (mixed $state, Set $set, Get $get): void {
                    if ($get('quantity')) {
                        $this->calculateTotal($get('quantity'), $state, $set);
                    }
                });
        }

        return $component;
    }

    /**
     * Build calculated field (only for predefined templates)
     */
    private function buildCalculatedField(array $fieldConfig): TextInput
    {
        return TextInput::make($fieldConfig['key'])
            ->label($fieldConfig['label'])
            ->disabled()
            ->prefix($fieldConfig['prefix'] ?? '$')
            ->formatStateUsing(function (mixed $state, Get $get): mixed {
                if ($get('quantity') && $get('unit_price')) {
                    $quantity = (float) $get('quantity');
                    $unitPrice = (float) $get('unit_price');

                    return number_format($quantity * $unitPrice, 2, '.', '');
                }

                return $state ?: '0.00';
            });
    }

    /**
     * Centralized calculation logic
     */
    private function calculateTotal(float|string|null $quantity, float|string|null $unitPrice, callable $set): void
    {
        $quantity = (float) ($quantity ?? 0);
        $unitPrice = (float) ($unitPrice ?? 0);
        $total = $quantity * $unitPrice;
        $set('total', number_format($total, 2, '.', ''));
    }

    /**
     * Check if template is a business template with calculations
     */
    private function isBusinessTemplate(?string $template): bool
    {
        return in_array($template, ['invoice_items', 'order_items'], true);
    }

    /**
     * Calculate optimal column layout based on field count
     */
    private function calculateColumns(array $nestedFields): int
    {
        $fieldCount = count($nestedFields);

        return match (true) {
            $fieldCount <= 2 => 2,
            $fieldCount <= 4 => 2,
            $fieldCount <= 6 => 3,
            default => 2 // Fallback to 2 columns for readability
        };
    }

    /**
     * Determine if table layout should be used for better UX
     */
    private function shouldUseTableLayout(array $nestedFields, string $template): bool
    {
        // Use table layout for business templates with 3+ fields
        $businessTemplates = ['invoice_items', 'order_items', 'expense_items', 'shipping_items'];

        return in_array($template, $businessTemplates, true) && count($nestedFields) >= 3;
    }

    /**
     * Build table columns for table layout
     */
    private function buildTableColumns(array $nestedFields): array
    {
        $columns = [];

        foreach ($nestedFields as $fieldConfig) {
            $width = match ($fieldConfig['type']) {
                'currency', 'number', 'calculated' => '120px',
                'date' => '140px',
                'select' => '150px',
                default => null // Auto width
            };

            $column = TableColumn::make($fieldConfig['label']);

            $column->width($width);

            // Mark required columns
            if ($fieldConfig['required'] ?? false) {
                $column->markAsRequired();
            }

            $columns[] = $column;
        }

        return $columns;
    }

    /**
     * Build select options from field configuration
     */
    private function buildSelectOptions(array $fieldConfig): array
    {
        // Handle different option formats
        if (isset($fieldConfig['options'])) {
            $options = $fieldConfig['options'];

            // If it's already an associative array, use it
            if (is_array($options) && $options !== []) {
                // Handle simple array (from repeater simple format)
                if (array_is_list($options)) {
                    return array_combine($options, $options);
                }

                // Handle associative array
                return $options;
            }
        }

        // Default options if none specified
        return [
            (string) __('filaforms::admin.line_items.default_options.option_1') => (string) __('filaforms::admin.line_items.default_options.option_1'),
            (string) __('filaforms::admin.line_items.default_options.option_2') => (string) __('filaforms::admin.line_items.default_options.option_2'),
        ];
    }

    // Fila Forms Capability System
    public function getSupportedCapabilities(): array
    {
        return [
            FieldTypeCapability::VALIDATION,
            FieldTypeCapability::SETTINGS,
        ];
    }

    public function supportsCapability(FieldTypeCapability $capability): bool
    {
        return in_array($capability, $this->getSupportedCapabilities());
    }

    /**
     * Get template options (Single Source of Truth)
     */
    private function getTemplateOptions(): array
    {
        return [
            'invoice_items' => __('filaforms::admin.line_items.templates.invoice_items'),
            'order_items' => __('filaforms::admin.line_items.templates.order_items'),
            'expense_items' => __('filaforms::admin.line_items.templates.expense_items'),
            'attendees' => __('filaforms::admin.line_items.templates.attendees'),
            'shipping_items' => __('filaforms::admin.line_items.templates.shipping_items'),
            'custom' => __('filaforms::admin.line_items.templates.custom'),
        ];
    }

    /**
     * Get nested field schema for custom builder (Single Source of Truth)
     */
    public static function getNestedFieldSchema(): array
    {
        return [
            // Hidden key field - auto-generated from label
            TextInput::make('key')
                ->hidden()
                ->dehydrated(),

            Grid::make(3)->schema([
                TextInput::make('label')
                    ->label(__('filaforms::admin.line_items.nested_field.field_label.label'))
                    ->required()
                    ->placeholder(__('filaforms::admin.line_items.nested_field.field_label.placeholder'))
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (mixed $state, Set $set, Get $get): void {
                        // Auto-generate key from label
                        if (filled($state)) {
                            $key = str($state)
                                ->slug('_')
                                ->lower()
                                ->toString();
                            $set('key', $key);
                        }
                    })
                    ->afterStateHydrated(function (mixed $state, Set $set, Get $get): void {
                        // Auto-generate key on load if missing
                        if (filled($state) && empty($get('key'))) {
                            $key = str($state)
                                ->slug('_')
                                ->lower()
                                ->toString();
                            $set('key', $key);
                        }
                    }),

                Select::make('type')
                    ->label(__('filaforms::admin.line_items.nested_field.field_type.label'))
                    ->options([
                        'text' => __('filaforms::admin.line_items.field_types.text'),
                        'number' => __('filaforms::admin.line_items.field_types.number'),
                        'currency' => __('filaforms::admin.line_items.field_types.currency'),
                        'email' => __('filaforms::admin.line_items.field_types.email'),
                        'date' => __('filaforms::admin.line_items.field_types.date'),
                        'select' => __('filaforms::admin.line_items.field_types.select'),
                    ])
                    ->required(),

                Toggle::make('required')
                    ->label(__('filaforms::admin.line_items.nested_field.required.label'))
                    ->inline(false)
                    ->inlineLabel(false)
                    ->default(false),
            ]),

            // Options for dropdown fields
            Repeater::make('options')
                ->label(__('filaforms::admin.line_items.nested_field.dropdown_options.label'))
                ->helperText(__('filaforms::admin.line_items.nested_field.dropdown_options.help'))
                ->visible(fn (Get $get): bool => $get('type') === 'select')
                ->simple(
                    TextInput::make('option')
                        ->placeholder(__('filaforms::admin.line_items.nested_field.dropdown_options.placeholder'))
                        ->required()
                )
                ->addActionLabel(__('filaforms::admin.line_items.nested_field.dropdown_options.add_option'))
                ->defaultItems(0)
                ->minItems(1)
                ->columnSpanFull(),
        ];
    }

    /**
     * Get template fields (Single Source of Truth)
     */
    public static function getTemplateFields(string $template): array
    {
        return match ($template) {
            'invoice_items' => [
                ['key' => 'description', 'type' => 'text', 'label' => (string) __('filaforms::admin.line_items.template_fields.invoice_items.description.label'), 'required' => true, 'placeholder' => (string) __('filaforms::admin.line_items.template_fields.invoice_items.description.placeholder')],
                ['key' => 'quantity', 'type' => 'number', 'label' => (string) __('filaforms::admin.line_items.template_fields.invoice_items.quantity'), 'required' => true],
                ['key' => 'unit_price', 'type' => 'currency', 'label' => (string) __('filaforms::admin.line_items.template_fields.invoice_items.unit_price'), 'required' => true],
                ['key' => 'total', 'type' => 'calculated', 'label' => (string) __('filaforms::admin.line_items.template_fields.invoice_items.total'), 'readonly' => true],
            ],

            'order_items' => [
                ['key' => 'product', 'type' => 'text', 'label' => (string) __('filaforms::admin.line_items.template_fields.order_items.product'), 'required' => true],
                ['key' => 'sku', 'type' => 'text', 'label' => (string) __('filaforms::admin.line_items.template_fields.order_items.sku.label'), 'required' => false, 'placeholder' => (string) __('filaforms::admin.line_items.template_fields.order_items.sku.placeholder')],
                ['key' => 'quantity', 'type' => 'number', 'label' => (string) __('filaforms::admin.line_items.template_fields.order_items.quantity'), 'required' => true],
                ['key' => 'unit_price', 'type' => 'currency', 'label' => (string) __('filaforms::admin.line_items.template_fields.order_items.unit_price'), 'required' => true],
                ['key' => 'total', 'type' => 'calculated', 'label' => (string) __('filaforms::admin.line_items.template_fields.order_items.total'), 'readonly' => true],
            ],

            'expense_items' => [
                ['key' => 'category', 'type' => 'select', 'label' => (string) __('filaforms::admin.line_items.template_fields.expense_items.category.label'), 'required' => true, 'options' => [
                    (string) __('filaforms::admin.line_items.template_fields.expense_items.category.options.travel'),
                    (string) __('filaforms::admin.line_items.template_fields.expense_items.category.options.meals'),
                    (string) __('filaforms::admin.line_items.template_fields.expense_items.category.options.supplies'),
                    (string) __('filaforms::admin.line_items.template_fields.expense_items.category.options.other'),
                ]],
                ['key' => 'description', 'type' => 'text', 'label' => (string) __('filaforms::admin.line_items.template_fields.expense_items.description'), 'required' => true],
                ['key' => 'amount', 'type' => 'currency', 'label' => (string) __('filaforms::admin.line_items.template_fields.expense_items.amount'), 'required' => true],
                ['key' => 'date', 'type' => 'date', 'label' => (string) __('filaforms::admin.line_items.template_fields.expense_items.date'), 'required' => true],
            ],

            'attendees' => [
                ['key' => 'name', 'type' => 'text', 'label' => (string) __('filaforms::admin.line_items.template_fields.attendees.name'), 'required' => true],
                ['key' => 'email', 'type' => 'email', 'label' => (string) __('filaforms::admin.line_items.template_fields.attendees.email'), 'required' => true],
                ['key' => 'phone', 'type' => 'text', 'label' => (string) __('filaforms::admin.line_items.template_fields.attendees.phone.label'), 'required' => false, 'placeholder' => (string) __('filaforms::admin.line_items.template_fields.attendees.phone.placeholder')],
                ['key' => 'meal_preference', 'type' => 'select', 'label' => (string) __('filaforms::admin.line_items.template_fields.attendees.meal_preference.label'), 'required' => false, 'options' => [
                    (string) __('filaforms::admin.line_items.template_fields.attendees.meal_preference.options.vegetarian'),
                    (string) __('filaforms::admin.line_items.template_fields.attendees.meal_preference.options.vegan'),
                    (string) __('filaforms::admin.line_items.template_fields.attendees.meal_preference.options.regular'),
                    (string) __('filaforms::admin.line_items.template_fields.attendees.meal_preference.options.gluten_free'),
                ]],
            ],

            'shipping_items' => [
                ['key' => 'item', 'type' => 'text', 'label' => (string) __('filaforms::admin.line_items.template_fields.shipping_items.item'), 'required' => true],
                ['key' => 'weight', 'type' => 'number', 'label' => (string) __('filaforms::admin.line_items.template_fields.shipping_items.weight'), 'required' => true],
                ['key' => 'dimensions', 'type' => 'text', 'label' => (string) __('filaforms::admin.line_items.template_fields.shipping_items.dimensions.label'), 'required' => false, 'placeholder' => (string) __('filaforms::admin.line_items.template_fields.shipping_items.dimensions.placeholder')],
                ['key' => 'value', 'type' => 'currency', 'label' => (string) __('filaforms::admin.line_items.template_fields.shipping_items.value'), 'required' => true],
            ],

            default => []
        };
    }
}
