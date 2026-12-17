<?php

declare(strict_types=1);

use FilaForms\Core\Models\Form;
use FilaForms\Core\Tests\Fixtures\Models\User;

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

it('auto-generates slug from name when slug is not provided', function (): void {
    $form = Form::create([
        'name' => 'Donations',
        'active' => true,
    ]);

    expect($form->slug)->toBe('donations');
});

it('auto-generates unique slug when duplicate exists', function (): void {
    Form::factory()->create([
        'slug' => 'contact-form',
        'user_id' => auth()->id(),
    ]);

    $form = Form::create([
        'name' => 'Contact Form',
        'active' => true,
    ]);

    expect($form->slug)->toBe('contact-form-1');
});

it('allows same slug for different users', function (): void {
    $otherUser = User::factory()->create();

    Form::factory()->create([
        'slug' => 'contact-form',
        'user_id' => $otherUser->id,
    ]);

    $form = Form::create([
        'name' => 'Contact Form',
        'active' => true,
    ]);

    expect($form->slug)->toBe('contact-form');
});

it('preserves explicitly provided slug', function (): void {
    $form = Form::create([
        'name' => 'Donations',
        'slug' => 'my-custom-slug',
        'active' => true,
    ]);

    expect($form->slug)->toBe('my-custom-slug');
});

it('does not change slug when name is updated', function (): void {
    $form = Form::factory()->create([
        'name' => 'Original Name',
        'slug' => 'original-name',
    ]);

    $form->update(['name' => 'Updated Name']);

    expect($form->fresh()->slug)->toBe('original-name');
});
