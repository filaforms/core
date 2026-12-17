<?php

declare(strict_types=1);

use FilaForms\Core\Data\Experience\NotificationConfigData;
use FilaForms\Core\Mail\FormSubmissionAutoResponse;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;

mutates(FormSubmissionAutoResponse::class);

function tiptapWithMergeTag(string $tagId): string
{
    return json_encode([
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    ['type' => 'text', 'text' => 'Hello '],
                    ['type' => 'mergeTag', 'attrs' => ['id' => $tagId]],
                    ['type' => 'text', 'text' => ', thank you!'],
                ],
            ],
        ],
    ]);
}

function tiptapPlainText(string $text): string
{
    return json_encode([
        'type' => 'doc',
        'content' => [
            [
                'type' => 'paragraph',
                'content' => [
                    ['type' => 'text', 'text' => $text],
                ],
            ],
        ],
    ]);
}

test('auto-response renders merge tags in message body', function (): void {
    $form = Form::factory()->create([
        'notification_config' => NotificationConfigData::from([
            'enabled' => true,
            'channels' => ['email'],
            'sendAutoResponse' => true,
            'autoResponseEmailField' => 'email',
            'autoResponseSubject' => 'Thanks for your submission',
            'autoResponseMessage' => tiptapWithMergeTag('first_name'),
        ]),
    ]);

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => [
            'custom_fields' => [
                'first_name' => 'John',
                'email' => 'john@example.com',
            ],
        ],
    ]);

    $mailable = new FormSubmissionAutoResponse($form, $submission);
    $rendered = $mailable->render();

    expect($rendered)
        ->toContain('John')
        ->not->toContain('{{ first_name }}');
});

test('auto-response renders merge tags in subject line', function (): void {
    $form = Form::factory()->create([
        'notification_config' => NotificationConfigData::from([
            'enabled' => true,
            'channels' => ['email'],
            'sendAutoResponse' => true,
            'autoResponseEmailField' => 'email',
            'autoResponseSubject' => 'Thanks {{ first_name }} for your submission',
            'autoResponseMessage' => tiptapPlainText('We received your submission.'),
        ]),
    ]);

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => [
            'custom_fields' => [
                'first_name' => 'Jane',
                'email' => 'jane@example.com',
            ],
        ],
    ]);

    $mailable = new FormSubmissionAutoResponse($form, $submission);
    $envelope = $mailable->envelope();

    expect($envelope->subject)
        ->toContain('Jane')
        ->not->toContain('{{ first_name }}');
});

test('auto-response handles array values in merge tags', function (): void {
    $form = Form::factory()->create([
        'notification_config' => NotificationConfigData::from([
            'enabled' => true,
            'channels' => ['email'],
            'sendAutoResponse' => true,
            'autoResponseEmailField' => 'email',
            'autoResponseSubject' => 'Your interests: {{ interests }}',
            'autoResponseMessage' => tiptapWithMergeTag('interests'),
        ]),
    ]);

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => [
            'custom_fields' => [
                'interests' => ['coding', 'design'],
                'email' => 'user@example.com',
            ],
        ],
    ]);

    $mailable = new FormSubmissionAutoResponse($form, $submission);
    $rendered = $mailable->render();
    $envelope = $mailable->envelope();

    expect($rendered)->toContain('coding, design');
    expect($envelope->subject)->toContain('coding, design');
});

test('auto-response strips HTML from string merge tag values in subject', function (): void {
    $form = Form::factory()->create([
        'notification_config' => NotificationConfigData::from([
            'enabled' => true,
            'channels' => ['email'],
            'sendAutoResponse' => true,
            'autoResponseEmailField' => 'email',
            'autoResponseSubject' => 'From {{ name }}',
            'autoResponseMessage' => tiptapPlainText('Thanks.'),
        ]),
    ]);

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => [
            'custom_fields' => [
                'name' => '<p>John <strong>Doe</strong></p>',
                'email' => 'john@example.com',
            ],
        ],
    ]);

    $mailable = new FormSubmissionAutoResponse($form, $submission);
    $envelope = $mailable->envelope();

    expect($envelope->subject)->toContain('John Doe')
        ->not->toContain('<p>')
        ->not->toContain('<strong>');
});

test('auto-response strips HTML from array merge tag values in subject', function (): void {
    $form = Form::factory()->create([
        'notification_config' => NotificationConfigData::from([
            'enabled' => true,
            'channels' => ['email'],
            'sendAutoResponse' => true,
            'autoResponseEmailField' => 'email',
            'autoResponseSubject' => 'Interests: {{ interests }}',
            'autoResponseMessage' => tiptapPlainText('Thanks.'),
        ]),
    ]);

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => [
            'custom_fields' => [
                'interests' => ['<b>coding</b>', '<em>design</em>'],
                'email' => 'user@example.com',
            ],
        ],
    ]);

    $mailable = new FormSubmissionAutoResponse($form, $submission);
    $envelope = $mailable->envelope();

    expect($envelope->subject)->toContain('coding, design')
        ->not->toContain('<b>')
        ->not->toContain('<em>');
});

test('auto-response works without merge tags', function (): void {
    $form = Form::factory()->create([
        'notification_config' => NotificationConfigData::from([
            'enabled' => true,
            'channels' => ['email'],
            'sendAutoResponse' => true,
            'autoResponseEmailField' => 'email',
            'autoResponseSubject' => 'Thanks for your submission',
            'autoResponseMessage' => tiptapPlainText('We appreciate your feedback.'),
        ]),
    ]);

    $submission = FormSubmission::factory()->create([
        'form_id' => $form->id,
        'data' => [
            'custom_fields' => [
                'name' => 'Alice',
                'email' => 'alice@example.com',
            ],
        ],
    ]);

    $mailable = new FormSubmissionAutoResponse($form, $submission);
    $rendered = $mailable->render();
    $envelope = $mailable->envelope();

    expect($rendered)->toContain('We appreciate your feedback.');
    expect($envelope->subject)->toBe('Thanks for your submission');
});
