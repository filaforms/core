<?php

declare(strict_types=1);

use FilaForms\Core\Enums\FormEventType;
use FilaForms\Core\FilaForms;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Services\FormAnalyticsService;

mutates(FormAnalyticsService::class);

test('trackView creates a view event', function (): void {
    $form = Form::factory()->create();

    FormAnalyticsService::trackView($form);

    $eventModel = FilaForms::eventModel();

    expect($eventModel::where('form_id', $form->id)->where('event', FormEventType::VIEW)->count())->toBe(1);
});

test('trackView is idempotent within same session', function (): void {
    $form = Form::factory()->create();

    FormAnalyticsService::trackView($form);
    FormAnalyticsService::trackView($form);

    $eventModel = FilaForms::eventModel();

    expect($eventModel::where('form_id', $form->id)->where('event', FormEventType::VIEW)->count())->toBe(1);
});

test('trackStart creates view and start events', function (): void {
    $form = Form::factory()->create();

    FormAnalyticsService::trackStart($form);

    $eventModel = FilaForms::eventModel();

    expect($eventModel::where('form_id', $form->id)->where('event', FormEventType::VIEW)->count())->toBe(1)
        ->and($eventModel::where('form_id', $form->id)->where('event', FormEventType::START)->count())->toBe(1);
});

test('trackSubmit creates full funnel progression', function (): void {
    $form = Form::factory()->create();

    FormAnalyticsService::trackSubmit($form);

    $eventModel = FilaForms::eventModel();

    expect($eventModel::where('form_id', $form->id)->where('event', FormEventType::VIEW)->count())->toBe(1)
        ->and($eventModel::where('form_id', $form->id)->where('event', FormEventType::START)->count())->toBe(1)
        ->and($eventModel::where('form_id', $form->id)->where('event', FormEventType::SUBMIT)->count())->toBe(1);
});

test('formatDuration formats seconds correctly', function (int $seconds, string $expected): void {
    expect(FormAnalyticsService::formatDuration($seconds))->toBe($expected);
})->with([
    [0, '0s'],
    [30, '30s'],
    [59, '59s'],
    [60, '1m'],
    [90, '1m 30s'],
    [3600, '1h'],
    [3660, '1h 1m'],
    [7200, '2h'],
]);

test('formatDuration returns N/A for null', function (): void {
    expect(FormAnalyticsService::formatDuration(null))->toBe('N/A');
});
