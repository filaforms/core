<?php

declare(strict_types=1);

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Data\Submission\SubmissionMetadata;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;
use FilaForms\Core\Filament\Resources\FormResource;
use FilaForms\Core\Filament\Resources\FormResource\Pages\ViewFormSubmission;
use FilaForms\Core\Filament\Resources\FormResource\Schemas\SubmissionSchemaBuilder;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Tests\Fixtures\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\LaravelData\DataCollection;

mutates(ViewFormSubmission::class);

class OwnFormsOnlyResource extends FormResource
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }
}

class OwnFormsOnlyViewFormSubmission extends ViewFormSubmission
{
    protected static string $resource = OwnFormsOnlyResource::class;
}

beforeEach(function (): void {
    Features::setConfigurator(
        FeatureConfigurator::configure()->enable(FilaFormsFeature::SUBMISSION_DETAIL_PAGE)
    );

    $this->actingAs(User::factory()->create());
});

afterEach(function (): void {
    SubmissionSchemaBuilder::clearCache();
    Features::reset();
});

it('mounts with form record and submission', function (): void {
    $form = Form::factory()->create();
    $submission = FormSubmission::create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => ['name' => 'John']],
    ]);

    Livewire::test(ViewFormSubmission::class, [
        'record' => $form->id,
        'submission' => $submission->id,
    ])
        ->assertSuccessful();
});

it('validates submission belongs to form', function (): void {
    $form1 = Form::factory()->create();
    $form2 = Form::factory()->create();
    $submission = FormSubmission::create([
        'form_id' => $form2->id,
        'data' => ['custom_fields' => ['name' => 'John']],
    ]);

    Livewire::test(ViewFormSubmission::class, [
        'record' => $form1->id,
        'submission' => $submission->id,
    ])
        ->assertNotFound();
});

it('returns 404 for nonexistent submission', function (): void {
    $form = Form::factory()->create();

    Livewire::test(ViewFormSubmission::class, [
        'record' => $form->id,
        'submission' => 'nonexistent-id',
    ])
        ->assertNotFound();
});

it('displays submitted by user name', function (): void {
    $user = User::factory()->create(['name' => 'Jane Smith']);
    $form = Form::factory()->create();
    $submission = FormSubmission::create([
        'form_id' => $form->id,
        'user_id' => $user->id,
        'data' => ['custom_fields' => []],
    ]);

    Livewire::test(ViewFormSubmission::class, [
        'record' => $form->id,
        'submission' => $submission->id,
    ])
        ->assertSuccessful()
        ->assertSee('Jane Smith');
});

it('displays anonymous for submissions without user', function (): void {
    $form = Form::factory()->create();
    $submission = FormSubmission::create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => []],
    ]);

    Livewire::test(ViewFormSubmission::class, [
        'record' => $form->id,
        'submission' => $submission->id,
    ])
        ->assertSuccessful()
        ->assertSee('Anonymous');
});

it('displays metadata when present', function (): void {
    $form = Form::factory()->create();
    $submission = FormSubmission::create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => []],
        'metadata' => new SubmissionMetadata(
            referrer: 'https://example.com/landing',
            ipAddress: '203.0.113.42',
            userAgent: 'Mozilla/5.0 TestBrowser',
        ),
    ]);

    Livewire::test(ViewFormSubmission::class, [
        'record' => $form->id,
        'submission' => $submission->id,
    ])
        ->assertSuccessful()
        ->assertSee('https://example.com/landing')
        ->assertSee('203.0.113.42')
        ->assertSee('Mozilla/5.0 TestBrowser');
});

it('shows page heading with submission number when available', function (): void {
    $form = Form::factory()->create();
    $submission = FormSubmission::create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => []],
        'number' => 42,
    ]);

    $component = Livewire::test(ViewFormSubmission::class, [
        'record' => $form->id,
        'submission' => $submission->id,
    ]);

    expect($component->instance()->getTitle())->toBe('Submission #42');
});

it('shows page heading with submission ID when number is null', function (): void {
    $form = Form::factory()->create();
    $submission = FormSubmission::create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => []],
    ]);

    $component = Livewire::test(ViewFormSubmission::class, [
        'record' => $form->id,
        'submission' => $submission->id,
    ]);

    expect($component->instance()->getTitle())->toBe('Submission #'.$submission->id);
});

it('has correct breadcrumbs', function (): void {
    $form = Form::factory()->create(['name' => 'Contact Us']);
    $submission = FormSubmission::create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => []],
        'number' => 7,
    ]);

    $component = Livewire::test(ViewFormSubmission::class, [
        'record' => $form->id,
        'submission' => $submission->id,
    ]);

    $breadcrumbs = $component->instance()->getBreadcrumbs();

    expect($breadcrumbs)->toHaveCount(3)
        ->and(array_values($breadcrumbs)[1])->toBe('Contact Us')
        ->and(array_values($breadcrumbs)[2])->toBe('Submission #7');
});

it('displays dynamic form field values from submission data', function (): void {
    $fieldCode = 'full_name';

    $form = Form::factory()->create([
        'form_schema' => FormSchemaData::from([
            'sections' => [
                FormSectionData::from([
                    'id' => Str::ulid()->toString(),
                    'name' => 'Personal Info',
                    'code' => 'personal_info',
                    'sortOrder' => 0,
                    'active' => true,
                    'fields' => new DataCollection(FormFieldData::class, [
                        FormFieldData::from([
                            'id' => Str::ulid()->toString(),
                            'code' => $fieldCode,
                            'type' => 'text',
                            'label' => 'Full Name',
                            'description' => null,
                            'placeholder' => null,
                            'validationRules' => new DataCollection(ValidationRuleData::class, []),
                            'settings' => new FormFieldSettingsData,
                            'width' => '100',
                            'sortOrder' => 0,
                            'active' => true,
                            'options' => [],
                        ]),
                    ]),
                ]),
            ],
        ]),
    ]);

    $submission = FormSubmission::create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => [$fieldCode => 'Alice Johnson']],
    ]);

    Livewire::test(ViewFormSubmission::class, [
        'record' => $form->id,
        'submission' => $submission->id,
    ])
        ->assertSuccessful()
        ->assertSee('Personal Info')
        ->assertSee('Alice Johnson');
});

it('is not registered when feature flag is disabled', function (): void {
    Features::setConfigurator(
        FeatureConfigurator::configure()
    );

    $pages = FormResource::getPages();

    expect($pages)->not->toHaveKey('view-submission');
});

it('is registered when feature flag is enabled', function (): void {
    $pages = FormResource::getPages();

    expect($pages)->toHaveKey('view-submission');
});

it('resolves the form through the resource query', function (): void {
    $someoneElsesForm = Form::factory()->create(['user_id' => User::factory()->create()->id]);
    $submission = FormSubmission::create([
        'form_id' => $someoneElsesForm->id,
        'data' => ['custom_fields' => ['name' => 'John']],
    ]);

    Livewire::test(OwnFormsOnlyViewFormSubmission::class, [
        'record' => $someoneElsesForm->id,
        'submission' => $submission->id,
    ])
        ->assertNotFound();
});

it('links no download for a stored file key outside the form directory', function (string $key, bool $linked): void {
    Storage::fake('local');

    $form = Form::factory()->create([
        'form_schema' => FormSchemaData::from([
            'sections' => [
                FormSectionData::from([
                    'name' => 'Files',
                    'code' => 'files',
                    'fields' => [FormFieldData::from(makeFieldArray(['code' => 'resume', 'type' => 'file-upload', 'label' => 'Resume']))],
                ]),
            ],
        ]),
    ]);

    $submission = FormSubmission::create([
        'form_id' => $form->id,
        'data' => ['custom_fields' => ['resume' => [
            'key' => str_replace('{form}', (string) $form->id, $key),
            'original_name' => 'resume.pdf',
            'mime_type' => 'application/pdf',
        ]]],
    ]);

    $html = Livewire::test(ViewFormSubmission::class, [
        'record' => $form->id,
        'submission' => $submission->id,
    ])
        ->assertSee('resume.pdf')
        ->html();

    expect(str_contains($html, 'stored-file-name'))->toBe($linked);
})->with([
    'own form' => ['{form}/stored-file-name.pdf', true],
    'traversal' => ['{form}/../other/stored-file-name.pdf', false],
    'another form' => ['other-form/stored-file-name.pdf', false],
]);
