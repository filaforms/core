<?php

declare(strict_types=1);

use FilaForms\Core\Components\Forms\PhoneComponent;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\FieldTypes\Definitions\PhoneFieldType;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;
use Spatie\LaravelData\DataCollection;

mutates(PhoneFieldType::class);

function createPhoneFieldData(array $overrides = [], array $additionalSettings = []): FormFieldData
{
    return FormFieldData::from(array_merge([
        'id' => Str::ulid()->toString(),
        'code' => 'phone',
        'type' => 'phone',
        'label' => 'Phone',
        'description' => null,
        'placeholder' => null,
        'validationRules' => new DataCollection(ValidationRuleData::class, []),
        'settings' => new FormFieldSettingsData(additional: $additionalSettings),
        'width' => '100',
        'sortOrder' => 0,
        'active' => true,
        'options' => [],
    ], $overrides));
}

describe('PhoneComponent', function (): void {

    it('creates a TextInput component', function (): void {
        $field = createPhoneFieldData();
        $component = (new PhoneComponent)->create($field);

        expect($component)->toBeInstanceOf(TextInput::class);
    });

    it('includes a phone validation message with format', function (): void {
        $field = createPhoneFieldData();
        $component = (new PhoneComponent)->create($field);

        $messages = $component->getValidationMessages();

        expect($messages)
            ->toHaveKey('regex')
            ->and($messages['regex'])->toBe('Please enter a valid phone number in the format (XXX) XXX-XXXX.');
    });

    it('applies US phone mask by default', function (): void {
        $field = createPhoneFieldData();
        $component = (new PhoneComponent)->create($field);

        expect($component->getMask())->not->toBeNull();
    });

    it('uses config placeholder when field placeholder is null', function (): void {
        $field = createPhoneFieldData();
        $component = (new PhoneComponent)->create($field);

        expect($component->getPlaceholder())->toBe('(XXX) XXX-XXXX');
    });

    it('uses field-level placeholder when set', function (): void {
        $field = createPhoneFieldData(['placeholder' => 'Enter phone']);
        $component = (new PhoneComponent)->create($field);

        expect($component->getPlaceholder())->toBe('Enter phone');
    });

    it('has no placeholder when config placeholder is null', function (): void {
        config()->set('filaforms.formats.phone.placeholder');

        $field = createPhoneFieldData();
        $component = (new PhoneComponent)->create($field);

        expect($component->getPlaceholder())->toBeNull();
    });

    it('uses field-level placeholder even when config placeholder is null', function (): void {
        config()->set('filaforms.formats.phone.placeholder');

        $field = createPhoneFieldData(['placeholder' => 'Enter phone']);
        $component = (new PhoneComponent)->create($field);

        expect($component->getPlaceholder())->toBe('Enter phone');
    });

    it('dehydrates empty and whitespace-only phone values to null', function (): void {
        $field = createPhoneFieldData();
        $component = (new PhoneComponent)->create($field);

        $ref = new ReflectionProperty($component, 'dehydrateStateUsing');
        $dehydrate = $ref->getValue($component);

        expect($dehydrate(null))->toBeNull()
            ->and($dehydrate(''))->toBeNull()
            ->and($dehydrate('   '))->toBeNull();
    });

    it('dehydrates valid phone number and trims whitespace', function (): void {
        $field = createPhoneFieldData();
        $component = (new PhoneComponent)->create($field);

        $ref = new ReflectionProperty($component, 'dehydrateStateUsing');
        $dehydrate = $ref->getValue($component);

        expect($dehydrate('5551234567'))->toBe('5551234567')
            ->and($dehydrate(' 5551234567 '))->toBe('5551234567');
    });
});
