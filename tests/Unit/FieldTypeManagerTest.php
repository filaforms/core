<?php

declare(strict_types=1);

use FilaForms\Core\Services\FieldTypeManager;

mutates(FieldTypeManager::class);

it('propagates postSubmissionComponent through FieldTypeManager', function (): void {
    $manager = app(FieldTypeManager::class);

    $textType = $manager->get('text');
    expect($textType)->not->toBeNull();
    expect($textType->postSubmissionComponent)->toBeNull();
    expect($textType->scripts)->toBe([]);
    expect($textType->onFieldTypeSelected)->toBeNull();
});
