<?php

declare(strict_types=1);

use FilaForms\Core\Enums\FieldTypeCapability;
use FilaForms\Core\FieldTypes\Definitions\LineItemsFieldType;
use FilaForms\Core\Services\FieldTypeManager;

mutates(LineItemsFieldType::class);

describe('LineItemsFieldType', function (): void {
    it('can be registered and retrieved from FieldTypeManager', function (): void {
        $fieldTypeManager = app(FieldTypeManager::class);

        $lineItemsType = $fieldTypeManager->get('line-items');

        expect($lineItemsType)->not()->toBeNull()
            ->and($lineItemsType->key)->toBe('line-items')
            ->and($lineItemsType->label)->toBe('Line Items')
            ->and($lineItemsType->icon)->toBe('heroicon-o-list-bullet')
            ->and($lineItemsType->priority)->toBe(400)
            ->and($lineItemsType->dataType->value)->toBe('multi_choice');
    });

    it('supports the correct capabilities', function (): void {
        $fieldTypeManager = app(FieldTypeManager::class);

        // LineItemsFieldType only supports validation and settings
        expect($fieldTypeManager->supportsCapability('line-items', 'validation'))->toBeTrue()
            ->and($fieldTypeManager->supportsCapability('line-items', 'settings'))->toBeTrue()
            ->and($fieldTypeManager->supportsCapability('line-items', 'description'))->toBeFalse()
            ->and($fieldTypeManager->supportsCapability('line-items', 'options'))->toBeFalse()
            ->and($fieldTypeManager->supportsCapability('line-items', 'placeholder'))->toBeFalse();
    });

    it('appears in the field type list with proper priority', function (): void {
        $fieldTypeManager = app(FieldTypeManager::class);

        $allTypes = $fieldTypeManager->all();
        $lineItemsType = $allTypes->firstWhere('key', 'line-items');

        expect($lineItemsType)->not()->toBeNull()
            ->and($allTypes->count())->toBeGreaterThan(20)
            ->and($lineItemsType->priority)->toBe(400);
    });

    it('has proper field type capabilities', function (): void {
        $fieldType = new LineItemsFieldType;

        // LineItemsFieldType only supports validation and settings
        expect($fieldType->getSupportedCapabilities())->toContain(
            FieldTypeCapability::VALIDATION,
            FieldTypeCapability::SETTINGS
        );
    });
});

describe('LineItemsFieldType Templates', function (): void {
    it('provides invoice items template with correct structure', function (): void {
        $invoiceFields = LineItemsFieldType::getTemplateFields('invoice_items');

        expect($invoiceFields)->toHaveCount(4)
            ->and($invoiceFields[0]['key'])->toBe('description')
            ->and($invoiceFields[1]['key'])->toBe('quantity')
            ->and($invoiceFields[2]['key'])->toBe('unit_price')
            ->and($invoiceFields[3]['key'])->toBe('total')
            ->and($invoiceFields[0]['required'])->toBeTrue()
            ->and($invoiceFields[3]['type'])->toBe('calculated');
    });

    it('provides expense items template with correct structure', function (): void {
        $expenseFields = LineItemsFieldType::getTemplateFields('expense_items');

        expect($expenseFields)->toHaveCount(4)
            ->and($expenseFields[0]['key'])->toBe('category')
            ->and($expenseFields[0]['type'])->toBe('select')
            ->and($expenseFields[0]['options'])->toContain('Travel', 'Meals', 'Supplies', 'Other');
    });

    it('provides attendees template for event management', function (): void {
        $attendeeFields = LineItemsFieldType::getTemplateFields('attendees');

        expect($attendeeFields)->toHaveCount(4)
            ->and($attendeeFields[1]['type'])->toBe('email')
            ->and($attendeeFields[3]['key'])->toBe('meal_preference')
            ->and($attendeeFields[3]['type'])->toBe('select');
    });
});
