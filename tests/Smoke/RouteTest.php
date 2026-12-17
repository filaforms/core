<?php

declare(strict_types=1);

use FilaForms\Core\Models\Form;
use FilaForms\Core\Tests\Fixtures\Models\User;

test('public form route returns successful response', function (): void {
    $form = Form::factory()->active()->create();

    $this->get('/filaforms/'.$form->id)
        ->assertSuccessful();
});

test('file download route without signature returns 403', function (): void {
    $this->actingAs(User::factory()->create());

    $this->get('/filaforms/files/test.pdf')
        ->assertForbidden();
});

test('nonexistent form returns 404', function (): void {
    $this->get('/filaforms/01HG3J5Z7W8XNBQHK1RQ5MZXYZ')
        ->assertNotFound();
});
