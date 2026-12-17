<?php

declare(strict_types=1);

use FilaForms\Core\Filament\Resources\FormResource\Pages\ListForms;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Tests\Fixtures\Models\User;
use Livewire\Livewire;

mutates(ListForms::class);

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

it('can clone a form with a new name', function (): void {
    $form = Form::factory()->create([
        'name' => 'Contact Form',
        'slug' => 'contact-form',
        'active' => true,
    ]);

    Livewire::test(ListForms::class)
        ->callTableAction('replicate', $form, data: [
            'name' => 'Contact Form Copy',
        ]);

    expect(Form::count())->toBe(2);

    $clone = Form::where('id', '!=', $form->id)->first();

    expect($clone->name)->toBe('Contact Form Copy')
        ->and($clone->slug)->not->toBe($form->slug)
        ->and($clone->slug)->toContain('contact-form-copy')
        ->and($clone->active)->toBeFalse();
});
