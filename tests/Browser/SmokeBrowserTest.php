<?php

declare(strict_types=1);

use FilaForms\Core\Models\Form;

test('public form page has no javascript errors', function (): void {
    $form = Form::factory()->create([
        'active' => true,
        'starts_at' => null,
        'ends_at' => null,
    ]);

    $this->visit('/filaforms/'.$form->id)
        ->assertNoJavaScriptErrors();
});
