<?php

declare(strict_types=1);

use FilaForms\Core\Enums\FieldTypeCapability;
use FilaForms\Core\FieldTypes\Definitions\SignatureFieldType;
use FilaForms\Core\Services\FieldTypeManager;

mutates(SignatureFieldType::class);

describe('SignatureFieldType', function (): void {
    it('can be registered and retrieved from FieldTypeManager', function (): void {
        $fieldTypeManager = app(FieldTypeManager::class);

        $signatureType = $fieldTypeManager->get('signature');

        expect($signatureType)->not()->toBeNull()
            ->and($signatureType->key)->toBe('signature')
            ->and($signatureType->label)->toBe('Signature')
            ->and($signatureType->icon)->toBe('heroicon-o-pencil-square')
            ->and($signatureType->priority)->toBe(450)
            ->and($signatureType->dataType->value)->toBe('text');
    });

    it('supports the correct capabilities', function (): void {
        $fieldTypeManager = app(FieldTypeManager::class);

        expect($fieldTypeManager->supportsCapability('signature', 'validation'))->toBeTrue()
            ->and($fieldTypeManager->supportsCapability('signature', 'placeholder'))->toBeTrue()
            ->and($fieldTypeManager->supportsCapability('signature', 'settings'))->toBeFalse()
            ->and($fieldTypeManager->supportsCapability('signature', 'description'))->toBeFalse()
            ->and($fieldTypeManager->supportsCapability('signature', 'options'))->toBeFalse();
    });

    it('appears in the field type list with proper priority', function (): void {
        $fieldTypeManager = app(FieldTypeManager::class);

        $allTypes = $fieldTypeManager->all();
        $signatureType = $allTypes->firstWhere('key', 'signature');

        expect($signatureType)->not()->toBeNull()
            ->and($allTypes->count())->toBeGreaterThan(20)
            ->and($signatureType->priority)->toBe(450);
    });

    it('has proper field type capabilities', function (): void {
        $fieldType = new SignatureFieldType;

        expect($fieldType->getSupportedCapabilities())->toContain(
            FieldTypeCapability::VALIDATION,
            FieldTypeCapability::PLACEHOLDER
        )
            ->and($fieldType->getSupportedCapabilities())->not()->toContain(
                FieldTypeCapability::SETTINGS
            );
    });
});
