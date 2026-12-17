<?php

declare(strict_types=1);

use FilaForms\Core\Http\Controllers\PublicFormController;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Models\Form;
use Livewire\Livewire;

mutates(PublicFormController::class);

beforeEach(function (): void {
    $this->form = Form::factory()->create([
        'name' => 'Contact Form',
        'slug' => 'contact-form',
        'active' => true,
        'starts_at' => null,
        'ends_at' => null,
    ]);
});

test('form displays correctly at public route using ID', function (): void {
    // Test with ULID
    $response = $this->get('/filaforms/'.$this->form->id);

    $response->assertStatus(200)
        ->assertViewIs('filaforms::public.show')
        ->assertSee($this->form->name)
        ->assertSeeLivewire(FormRenderer::class);
});

test('form displays correctly at public route using ULID', function (): void {
    // Test with ULID
    $response = $this->get('/filaforms/'.$this->form->id);

    $response->assertStatus(200)
        ->assertViewIs('filaforms::public.show')
        ->assertSee($this->form->name)
        ->assertSeeLivewire(FormRenderer::class);
});

test('form component handles submission workflow', function (): void {
    $component = Livewire::test(FormRenderer::class, ['formRecord' => $this->form])
        ->call('submit');

    $component->assertDispatched('form-submitted');
});
