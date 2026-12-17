<?php

declare(strict_types=1);

use FilaForms\Core\FilaFormsServiceProvider;
use FilaForms\Core\Livewire\FormBuilder;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Livewire\LiveFormPreview;
use FilaForms\Core\Livewire\ManageFormSection;
use Livewire\Livewire;

mutates(FilaFormsServiceProvider::class);

test('livewire components are discoverable', function (): void {
    expect(Livewire::new('filaforms::form-builder'))
        ->toBeInstanceOf(FormBuilder::class);
    expect(Livewire::new('filaforms::form-renderer'))
        ->toBeInstanceOf(FormRenderer::class);
    expect(Livewire::new('filaforms::manage-form-section'))
        ->toBeInstanceOf(ManageFormSection::class);
    expect(Livewire::new('filaforms::live-form-preview'))
        ->toBeInstanceOf(LiveFormPreview::class);
});

test('livewire component views exist', function (): void {
    expect(view()->exists('filaforms::livewire.form-builder'))->toBeTrue();
    expect(view()->exists('filaforms::livewire.form-renderer'))->toBeTrue();
    expect(view()->exists('filaforms::livewire.manage-form-section'))->toBeTrue();
    expect(view()->exists('filaforms::livewire.live-form-preview'))->toBeTrue();
});
