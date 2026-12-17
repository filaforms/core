<?php

declare(strict_types=1);

use FilaForms\Core\Actions\ProcessFormSubmissionAction;
use FilaForms\Core\Data\Submission\SubmissionMetadata;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Models\Form;
use Illuminate\Http\Request;

mutates(FormRenderer::class);

it('saves metadata from HTTP request headers', function (): void {
    $request = Request::create('/submit', 'POST', server: [
        'REMOTE_ADDR' => '203.0.113.42',
        'HTTP_REFERER' => 'https://example.com/landing-page',
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
    ]);
    app()->instance('request', $request);

    $form = Form::factory()->create();
    $action = app(ProcessFormSubmissionAction::class);

    $submission = $action->execute($form, ['name' => 'Test']);

    expect($submission->metadata)->toBeInstanceOf(SubmissionMetadata::class)
        ->and($submission->metadata->referrer)->toBe('https://example.com/landing-page')
        ->and($submission->metadata->ipAddress)->toBe('203.0.113.42')
        ->and($submission->metadata->userAgent)->toBe('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)');
});

it('saves null metadata fields when no request headers are present', function (): void {
    $request = Request::create('/submit', 'POST', server: [
        'HTTP_USER_AGENT' => '',
    ]);
    app()->instance('request', $request);

    $form = Form::factory()->create();
    $action = app(ProcessFormSubmissionAction::class);

    $submission = $action->execute($form, ['name' => 'Test']);

    expect($submission->metadata)->toBeInstanceOf(SubmissionMetadata::class)
        ->and($submission->metadata->referrer)->toBeNull()
        ->and($submission->metadata->ipAddress)->toBe('127.0.0.1')
        ->and($submission->metadata->userAgent)->toBeNull();
});

it('truncates referrer at 512 characters', function (): void {
    $longReferrer = 'https://example.com/'.str_repeat('a', 600);
    expect(mb_strlen($longReferrer))->toBeGreaterThan(512);

    $request = Request::create('/submit', 'POST', server: [
        'HTTP_REFERER' => $longReferrer,
        'HTTP_USER_AGENT' => 'TestBot/1.0',
    ]);
    app()->instance('request', $request);

    $form = Form::factory()->create();
    $action = app(ProcessFormSubmissionAction::class);

    $submission = $action->execute($form, ['name' => 'Test']);

    expect(mb_strlen($submission->metadata->referrer))->toBe(512)
        ->and($submission->metadata->referrer)->toBe(mb_substr($longReferrer, 0, 512));
});

it('truncates user_agent at 1000 characters', function (): void {
    $longUserAgent = 'Mozilla/5.0 '.str_repeat('x', 1100);
    expect(mb_strlen($longUserAgent))->toBeGreaterThan(1000);

    $request = Request::create('/submit', 'POST', server: [
        'HTTP_USER_AGENT' => $longUserAgent,
    ]);
    app()->instance('request', $request);

    $form = Form::factory()->create();
    $action = app(ProcessFormSubmissionAction::class);

    $submission = $action->execute($form, ['name' => 'Test']);

    expect(mb_strlen($submission->metadata->userAgent))->toBe(1000)
        ->and($submission->metadata->userAgent)->toBe(mb_substr($longUserAgent, 0, 1000));
});
