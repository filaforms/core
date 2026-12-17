<?php

declare(strict_types=1);

use FilaForms\Core\Actions\GetFormSubmissionStatsAction;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;

mutates(GetFormSubmissionStatsAction::class);

test('returns zero stats for form with no submissions', function (): void {
    $form = Form::factory()->create();
    $action = new GetFormSubmissionStatsAction;

    $stats = $action->execute($form);

    expect($stats['total_count'])->toBe(0)
        ->and($stats['today_count'])->toBe(0)
        ->and($stats['this_week_count'])->toBe(0)
        ->and($stats['this_month_count'])->toBe(0)
        ->and($stats['average_per_day'])->toBe(0.0)
        ->and($stats['latest_submission'])->toBeNull();
});

test('counts submissions correctly', function (): void {
    $form = Form::factory()->create();
    FormSubmission::factory()->count(5)->create([
        'form_id' => $form->id,
        'created_at' => now(),
    ]);

    $action = new GetFormSubmissionStatsAction;
    $stats = $action->execute($form);

    expect($stats['total_count'])->toBe(5)
        ->and($stats['today_count'])->toBe(5)
        ->and($stats['latest_submission'])->not->toBeNull();
});

test('calculates average per day correctly', function (): void {
    $form = Form::factory()->create();

    // 10 submissions over 10 days
    for ($i = 0; $i < 10; $i++) {
        FormSubmission::factory()->create([
            'form_id' => $form->id,
            'created_at' => now()->subDays($i),
        ]);
    }

    $action = new GetFormSubmissionStatsAction;
    $stats = $action->execute($form);

    expect($stats['total_count'])->toBe(10)
        ->and($stats['average_per_day'])->toBeGreaterThan(0);
});
