<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;
use FilaForms\Core\Livewire\FormBuilder;
use FilaForms\Core\Livewire\ManageFormSection;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\Features;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\LaravelData\DataCollection;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Features::setConfigurator(
        FeatureConfigurator::configure()->enable(FilaFormsFeature::FIELD_UI_WIDTH_CONTROL)
    );

    $this->form = Form::factory()->create([
        'form_schema' => FormSchemaData::from([
            'sections' => [
                FormSectionData::from([
                    'id' => 'section-1',
                    'code' => 'section-1',
                    'name' => 'Test Section',
                    'type' => 'section',
                    'sortOrder' => 0,
                    'active' => true,
                    'fields' => [
                        FormFieldData::from([
                            'id' => 'field-1',
                            'code' => 'field_1',
                            'type' => 'text',
                            'label' => 'A Deliberately Long Field Label',
                            'description' => null,
                            'placeholder' => null,
                            'validationRules' => new DataCollection(ValidationRuleData::class, []),
                            'settings' => new FormFieldSettingsData,
                            'width' => '100',
                            'sortOrder' => 0,
                            'active' => true,
                            'options' => new DataCollection(FormFieldOptionData::class, []),
                        ]),
                    ],
                ]),
            ],
        ]),
    ]);

    $this->section = $this->form->getFormSchema()->sections->first()->toArray();
});

describe('builder hover does not disturb layout', function (): void {

    it('reveals the width control without a display toggle', function (): void {
        $html = Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])->html();

        expect($html)->not->toContain('x-show="!editing && isHovered"');
    });

    it('keeps the width control out of the layout flow', function (): void {
        $html = Livewire::test(ManageFormSection::class, [
            'form' => $this->form,
            'section' => $this->section,
        ])->html();

        expect($html)->toContain('right-full')
            ->and($html)->toContain('group-hover:visible');
    });

    it('pins the tooltip root so hovering cannot scroll the page', function (): void {
        $html = Livewire::test(FormBuilder::class, ['form' => $this->form])->html();

        expect(preg_replace('/\s+/', '', $html))
            ->toContain('[data-tippy-root]{position:absolute;top:0;left:0;}');
    });
});
