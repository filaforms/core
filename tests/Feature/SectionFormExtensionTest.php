<?php

declare(strict_types=1);

use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Filament\Schemas\SectionForm;
use FilaForms\Core\Livewire\FormBuilder;
use FilaForms\Core\Livewire\ManageFormSection;
use FilaForms\Core\Models\Form;
use Filament\Forms\Components\Toggle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

afterEach(function (): void {
    SectionForm::flushSchemaExtensions();
});

/**
 * @return array<int, string>
 */
function sectionSchemaFieldNames(): array
{
    return array_values(array_filter(array_map(
        fn (object $component): ?string => method_exists($component, 'getName') ? $component->getName() : null,
        SectionForm::schema(),
    )));
}

it('appends extension components to the section schema', function (): void {
    SectionForm::extendSchemaUsing(fn (array $schema): array => [
        ...$schema,
        Toggle::make('settings.render_as_tab'),
    ]);

    expect(sectionSchemaFieldNames())->toContain('settings.render_as_tab');
});

it('returns the base schema unchanged when no extensions are registered', function (): void {
    expect(SectionForm::schema())->toHaveCount(1);
});

it('applies multiple registered extensions in order', function (): void {
    SectionForm::extendSchemaUsing(fn (array $schema): array => [...$schema, Toggle::make('settings.a')]);
    SectionForm::extendSchemaUsing(fn (array $schema): array => [...$schema, Toggle::make('settings.b')]);

    expect(sectionSchemaFieldNames())->toContain('settings.a')->toContain('settings.b');
});

it('round-trips and persists an injected settings key when editing a section', function (): void {
    SectionForm::extendSchemaUsing(fn (array $schema): array => [
        ...$schema,
        Toggle::make('settings.render_as_tab'),
    ]);

    $form = Form::factory()->create([
        'form_schema' => FormSchemaData::from([
            'sections' => [
                FormSectionData::from([
                    'id' => 'section-1',
                    'code' => 'section-1',
                    'name' => 'Original',
                    'sortOrder' => 0,
                    'active' => true,
                    'settings' => ['existing_key' => 'keep-me'],
                    'fields' => [],
                ]),
            ],
        ]),
    ]);

    Livewire::test(ManageFormSection::class, [
        'form' => $form,
        'section' => ['id' => 'section-1', 'code' => 'section-1', 'name' => 'Original'],
    ])
        ->callAction('edit', [
            'name' => 'Original',
            'description' => null,
            'settings' => ['render_as_tab' => true],
        ])
        ->assertHasNoErrors();

    $section = $form->fresh()->getFormSchema()->sections->first();

    expect($section->settings['render_as_tab'])->toBeTrue()
        ->and($section->settings['existing_key'])->toBe('keep-me');
});

it('preserves existing settings keys when updating a section with a partial payload', function (): void {
    $form = Form::factory()->create([
        'form_schema' => FormSchemaData::from([
            'sections' => [
                FormSectionData::from([
                    'id' => 'section-1',
                    'code' => 'section-1',
                    'name' => 'S',
                    'sortOrder' => 0,
                    'active' => true,
                    'settings' => ['a' => 1],
                    'fields' => [],
                ]),
            ],
        ]),
    ]);

    $form->updateSection('section-1', ['settings' => ['b' => 2]]);

    $section = $form->fresh()->getFormSchema()->sections->first();

    expect($section->settings)->toBe(['a' => 1, 'b' => 2]);
});

it('persists an injected settings key when creating a section', function (): void {
    SectionForm::extendSchemaUsing(fn (array $schema): array => [
        ...$schema,
        Toggle::make('settings.render_as_tab'),
    ]);

    $component = Livewire::test(FormBuilder::class, [
        'formSchema' => ['schema' => ['sections' => []]],
    ])->callAction('createSection', [
        'name' => 'Tabbed Section',
        'description' => null,
        'settings' => ['render_as_tab' => true],
    ]);

    $sections = $component->instance()->getFormSchemaArray()['schema']['sections'];

    expect($sections)->toHaveCount(1)
        ->and($sections[0]['settings']['render_as_tab'])->toBeTrue();
});
