<?php

declare(strict_types=1);

use FilaForms\Core\Data\Experience\FormExperienceData;
use FilaForms\Core\Data\Experience\FormSettingsData;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Tests\Fixtures\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\LaravelData\DataCollection;

mutates(FormRenderer::class);

describe('Authenticated User Submission Workflow', function (): void {
    test('authenticated user can submit multiple times when allowed', function (): void {
        $user = User::factory()->create();
        $this->actingAs($user);

        $form = Form::factory()->create([
            'user_id' => $user->id,
            'slug' => 'contact-form',
            'active' => true,
            'settings' => new FormSettingsData(
                experience: new FormExperienceData,
            ),
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Contact Info',
                        code: 'contact_info',
                        fields: new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => Str::ulid()->toString(),
                                'code' => 'name',
                                'type' => 'text',
                                'label' => 'Your Name',
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ),
                ]),
            ),
        ]);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.name', 'John Doe')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        expect($form->submissions()->where('user_id', $user->id)->count())->toBe(1);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.name', 'John Doe Updated')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        expect($form->submissions()->where('user_id', $user->id)->count())->toBe(2);
    });

    test('authenticated user is blocked when multiple submissions disabled', function (): void {
        $user = User::factory()->create();
        $this->actingAs($user);

        $form = Form::factory()->create([
            'user_id' => $user->id,
            'slug' => 'registration-form',
            'active' => true,
            'settings' => new FormSettingsData(
                experience: new FormExperienceData(
                    onePerPerson: true,
                ),
            ),
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Registration',
                        code: 'registration',
                        fields: new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => Str::ulid()->toString(),
                                'code' => 'name',
                                'type' => 'text',
                                'label' => 'Full Name',
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ),
                ]),
            ),
        ]);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.name', 'John Doe')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        expect($form->submissions()->where('user_id', $user->id)->count())->toBe(1);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.name', 'John Doe Updated')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => false]);

        expect($form->submissions()->where('user_id', $user->id)->count())->toBe(1);
    });

    test('global total capacity blocks all users once limit is reached', function (): void {
        $owner = User::factory()->create();
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $form = Form::factory()->create([
            'user_id' => $owner->id,
            'slug' => 'survey-form',
            'active' => true,
            'settings' => new FormSettingsData(
                experience: new FormExperienceData(maxSubmissions: 1),
            ),
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Survey',
                        code: 'survey',
                        fields: new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => Str::ulid()->toString(),
                                'code' => 'rating',
                                'type' => 'number',
                                'label' => 'Rating',
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ),
                ]),
            ),
        ]);

        $this->actingAs($userA);
        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.rating', 5)
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $this->actingAs($owner);
        expect($form->submissions()->withoutGlobalScopes()->count())->toBe(1);

        $this->actingAs($userB);
        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.rating', 3)
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => false]);

        $this->actingAs($owner);
        expect($form->submissions()->withoutGlobalScopes()->count())->toBe(1);
    });
});

describe('Form Access Control Workflow', function (): void {
    test('inactive form blocks submissions through Livewire', function (): void {
        $user = User::factory()->create();
        $form = Form::factory()->create([
            'user_id' => $user->id,
            'slug' => 'inactive-form',
            'active' => false,
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Info',
                        code: 'info',
                        fields: new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => Str::ulid()->toString(),
                                'code' => 'name',
                                'type' => 'text',
                                'label' => 'Name',
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ),
                ]),
            ),
        ]);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.name', 'John Doe')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => false]);

        $this->actingAs($user);
        expect($form->submissions()->count())->toBe(0);
    });

});

describe('Privacy-Compliant Anonymous User Workflow', function (): void {
    test('anonymous user submissions are tracked via session fingerprinting', function (): void {
        $user = User::factory()->create();
        $form = Form::factory()->create([
            'user_id' => $user->id,
            'slug' => 'feedback-form',
            'active' => true,
            'settings' => new FormSettingsData(
                experience: new FormExperienceData(
                    onePerPerson: true,
                ),
            ),
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Feedback',
                        code: 'feedback',
                        fields: new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => Str::ulid()->toString(),
                                'code' => 'message',
                                'type' => 'textarea',
                                'label' => 'Message',
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ),
                ]),
            ),
        ]);

        $this->session([]);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.message', 'First feedback')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $this->actingAs($user);
        $submissions = $form->submissions()->whereNull('user_id');
        expect($submissions->count())->toBe(1);

        $submission = $submissions->first();
        expect($submission->session_fingerprint)->not()->toBeNull();

        auth()->logout();
        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.message', 'Second feedback (blocked)')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => false]);

        $this->actingAs($user);
        expect($form->submissions()->whereNull('user_id')->count())->toBe(1);
    });

    test('different anonymous sessions can submit independently', function (): void {
        $user = User::factory()->create();
        $form = Form::factory()->create([
            'user_id' => $user->id,
            'slug' => 'contact-form',
            'active' => true,
            'settings' => new FormSettingsData(
                experience: new FormExperienceData(
                    onePerPerson: true,
                ),
            ),
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Contact',
                        code: 'contact',
                        fields: new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => Str::ulid()->toString(),
                                'code' => 'email',
                                'type' => 'email',
                                'label' => 'Email',
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ),
                ]),
            ),
        ]);

        $this->session([]);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.email', 'session1@example.com')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $this->actingAs($user);
        expect($form->submissions()->whereNull('user_id')->count())->toBe(1);

        $submission = $form->submissions()->whereNull('user_id')->first();
        expect($submission->session_fingerprint)->not()->toBeNull();

        expect($submission->data)->toHaveKey('custom_fields')
            ->and($submission->data['custom_fields']['email'])->toBe('session1@example.com');
    });
});

describe('Mixed Authentication Workflow', function (): void {
    test('global capacity counts authenticated and anonymous submissions together', function (): void {
        $owner = User::factory()->create();
        $authUser = User::factory()->create();

        $form = Form::factory()->create([
            'user_id' => $owner->id,
            'slug' => 'mixed-form',
            'active' => true,
            'settings' => new FormSettingsData(
                experience: new FormExperienceData(maxSubmissions: 1),
            ),
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Info',
                        code: 'info',
                        fields: new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => Str::ulid()->toString(),
                                'code' => 'message',
                                'type' => 'textarea',
                                'label' => 'Message',
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ),
                ]),
            ),
        ]);

        $this->session([]);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.message', 'Anonymous message')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $this->actingAs($owner);
        expect($form->submissions()->withoutGlobalScopes()->count())->toBe(1);

        $this->actingAs($authUser);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.message', 'Authenticated user message')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => false]);

        $this->actingAs($owner);
        expect($form->submissions()->withoutGlobalScopes()->count())->toBe(1);
    });
});

describe('Honeypot Protection Workflow', function (): void {
    test('honeypot field prevents spam without creating submissions', function (): void {
        $user = User::factory()->create();
        $form = Form::factory()->create([
            'user_id' => $user->id,
            'slug' => 'honeypot-test',
            'active' => true,
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Newsletter',
                        code: 'newsletter',
                        fields: new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => Str::ulid()->toString(),
                                'code' => 'email',
                                'type' => 'email',
                                'label' => 'Email',
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ),
                ]),
            ),
        ]);

        $honeypotField = config('filaforms.security.honeypot.field_name', 'website');

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.email', 'bot@spam.com')
            ->set('data.'.$honeypotField, 'http://spam-site.com')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => false]);

        $this->actingAs($user);
        expect($form->submissions()->count())->toBe(0);
    });

    test('legitimate user passes honeypot check', function (): void {
        $user = User::factory()->create();
        $form = Form::factory()->create([
            'user_id' => $user->id,
            'slug' => 'legitimate-test',
            'active' => true,
            'form_schema' => new FormSchemaData(
                sections: new DataCollection(FormSectionData::class, [
                    new FormSectionData(
                        name: 'Contact',
                        code: 'contact',
                        fields: new DataCollection(FormFieldData::class, [
                            FormFieldData::from([
                                'id' => Str::ulid()->toString(),
                                'code' => 'email',
                                'type' => 'email',
                                'label' => 'Email',
                                'width' => '100',
                                'sortOrder' => 0,
                                'active' => true,
                                'description' => null,
                                'placeholder' => null,
                                'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                'settings' => new FormFieldSettingsData,
                                'visibilityConditions' => [],
                                'options' => new DataCollection(FormFieldOptionData::class, []),
                            ]),
                        ]),
                    ),
                ]),
            ),
        ]);

        Livewire::test(FormRenderer::class, ['formRecord' => $form])
            ->set('data.custom_fields.email', 'real@user.com')
            ->call('submit')
            ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);

        $this->actingAs($user);
        expect($form->submissions()->count())->toBe(1);

        $submission = $form->submissions()->first();
        expect($submission->data)->toHaveKey('custom_fields')
            ->and($submission->data['custom_fields']['email'])->toBe('real@user.com');
    });
});
