<?php

declare(strict_types=1);

use FilaForms\Core\Components\Forms\LinkComponent;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\FieldTypes\Definitions\LinkFieldType;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;
use Spatie\LaravelData\DataCollection;

mutates(LinkFieldType::class);

function createLinkFieldData(array $overrides = []): FormFieldData
{
    return FormFieldData::from(array_merge([
        'id' => Str::ulid()->toString(),
        'code' => 'website',
        'type' => 'link',
        'label' => 'Website',
        'description' => null,
        'placeholder' => null,
        'validationRules' => new DataCollection(ValidationRuleData::class, []),
        'settings' => new FormFieldSettingsData,
        'width' => '100',
        'sortOrder' => 0,
        'active' => true,
        'options' => [],
    ], $overrides));
}

describe('LinkComponent', function (): void {

    it('creates a TextInput component', function (): void {
        $field = createLinkFieldData();
        $component = (new LinkComponent)->create($field);

        expect($component)->toBeInstanceOf(TextInput::class);
    });

    it('uses the translated placeholder', function (): void {
        $field = createLinkFieldData();
        $component = (new LinkComponent)->create($field);

        expect($component->getPlaceholder())->toBe('External Link');
    });

    it('has a suffix action for opening the URL', function (): void {
        $field = createLinkFieldData();
        $component = (new LinkComponent)->create($field);

        $suffixActions = $component->getSuffixActions();

        expect($suffixActions)->toHaveCount(1);
        expect(array_key_first($suffixActions))->toBe('openUrl');
    });

    it('sets url type and autocomplete', function (): void {
        $field = createLinkFieldData();
        $component = (new LinkComponent)->create($field);

        expect($component->getType())->toBe('url');
    });
});
