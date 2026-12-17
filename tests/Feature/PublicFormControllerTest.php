<?php

declare(strict_types=1);

use FilaForms\Core\Data\Experience\FormExperienceData;
use FilaForms\Core\Data\Experience\FormSettingsData;
use FilaForms\Core\Enums\DisplayMode;
use FilaForms\Core\Http\Controllers\PublicFormController;
use FilaForms\Core\Models\Form;

mutates(PublicFormController::class);

test('controller routes simple mode forms to show view', function (): void {
    $form = Form::factory()->create([
        'slug' => 'simple-form',
        'active' => true,
        'starts_at' => null,
        'ends_at' => null,
        'settings' => FormSettingsData::createDefault(),
    ]);

    // Form uses ULIDs - make sure the ID matches the expected format
    expect($form->id)->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/i');

    $response = $this->get('/filaforms/'.$form->id);

    $response->assertStatus(200)
        ->assertViewIs('filaforms::public.show');
});

test('controller routes wizard mode forms to show view', function (): void {
    $form = Form::factory()->create([
        'slug' => 'wizard-form',
        'active' => true,
        'starts_at' => null,
        'ends_at' => null,
        'settings' => new FormSettingsData(
            experience: new FormExperienceData(displayMode: DisplayMode::WIZARD),
        ),
    ]);

    $response = $this->get('/filaforms/'.$form->id);

    $response->assertStatus(200)
        ->assertViewIs('filaforms::public.show');
});

test('controller returns 404 for non-existent forms', function (): void {
    // Use a fake ULID format for non-existent form
    $response = $this->get('/filaforms/01HG3J5Z7W8XNBQHK1RQ5MZXYZ');

    $response->assertStatus(404);
});

test('controller shows user-friendly error for inactive forms', function (): void {
    $form = Form::factory()->create([
        'slug' => 'inactive-form',
        'active' => false,
    ]);

    $response = $this->get('/filaforms/'.$form->id);

    // Controller authorization shows user-friendly error with 403
    $response->assertStatus(403)
        ->assertViewIs('filaforms::public.unavailable')
        ->assertViewHas('form', $form)
        ->assertViewHas('message', 'This form is currently unavailable.');
});

test('controller shows user-friendly error for forms not yet started', function (): void {
    $form = Form::factory()->create([
        'slug' => 'future-form',
        'active' => true,
        'starts_at' => now()->addDay(),
    ]);

    $response = $this->get('/filaforms/'.$form->id);

    // Controller authorization shows user-friendly error with 403
    $response->assertStatus(403)
        ->assertViewIs('filaforms::public.unavailable')
        ->assertViewHas('form', $form)
        ->assertViewHas('message', 'This form is currently unavailable.');
});

test('controller shows user-friendly error for expired forms', function (): void {
    $form = Form::factory()->create([
        'slug' => 'expired-form',
        'active' => true,
        'starts_at' => now()->subDays(2),
        'ends_at' => now()->subDay(),
    ]);

    $response = $this->get('/filaforms/'.$form->id);

    // Controller authorization shows user-friendly error with 403
    $response->assertStatus(403)
        ->assertViewIs('filaforms::public.unavailable')
        ->assertViewHas('form', $form)
        ->assertViewHas('message', 'This form is currently unavailable.');
});
