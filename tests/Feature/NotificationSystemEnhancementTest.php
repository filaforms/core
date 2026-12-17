<?php

declare(strict_types=1);

use FilaForms\Core\Data\Experience\NotificationConfigData;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Events\FormSubmitted;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;
use FilaForms\Core\Listeners\SendFormNotifications;
use FilaForms\Core\Mail\FormSubmissionAutoResponse;
use FilaForms\Core\Mail\FormSubmissionNotification;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Tests\Fixtures\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Spatie\LaravelData\DataCollection;

mutates(NotificationConfigData::class);

// Removed FormTestDataBuilder - using Pest datasets instead

describe('Enhanced Notification System', function (): void {
    beforeEach(function (): void {
        Mail::fake();
        Event::fake();
        Features::reset();
    });

    describe('Feature Flag Integration', function (): void {
        it('configures features correctly', function (bool $adminEmailEnabled, bool $autoResponseEnabled, bool $appEnabled): void {
            $configurator = FeatureConfigurator::configure();

            if ($adminEmailEnabled) {
                $configurator->enable(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN);
            } else {
                $configurator->disable(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN);
            }

            if ($autoResponseEnabled) {
                $configurator->enable(FilaFormsFeature::NOTIFICATIONS_EMAIL_AUTO_RESPONSE);
            } else {
                $configurator->disable(FilaFormsFeature::NOTIFICATIONS_EMAIL_AUTO_RESPONSE);
            }

            if ($appEnabled) {
                $configurator->enable(FilaFormsFeature::NOTIFICATIONS_IN_APP);
            } else {
                $configurator->disable(FilaFormsFeature::NOTIFICATIONS_IN_APP);
            }

            config(['filaforms.features' => $configurator]);
            Features::reset();

            expect(Features::enabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN))->toBe($adminEmailEnabled);
            expect(Features::enabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_AUTO_RESPONSE))->toBe($autoResponseEnabled);
            expect(Features::enabled(FilaFormsFeature::NOTIFICATIONS_IN_APP))->toBe($appEnabled);
        })->with('feature_combinations');
    });

    describe('Auto-Response Email Functionality', function (): void {
        it('sends auto-response when configured correctly', function (): void {
            $user = User::factory()->create();

            $form = Form::factory()->create([
                'notification_config' => NotificationConfigData::from([
                    'enabled' => true,
                    'channels' => ['email'],
                    'sendAutoResponse' => true,
                    'autoResponseEmailField' => 'email-field',
                    'autoResponseSubject' => 'Thank you for contacting us',
                    'autoResponseMessage' => 'We received your message and will respond soon.',
                ]),
                'form_schema' => FormSchemaData::from([
                    'sections' => [
                        FormSectionData::from([
                            'name' => 'Contact Information',
                            'code' => 'section-1',
                            'id' => 'section-1',
                            'description' => null,
                            'settings' => [],
                            'sortOrder' => 0,
                            'active' => true,
                            'fields' => [
                                FormFieldData::from([
                                    'id' => 'email-field',
                                    'code' => 'email-field',
                                    'type' => 'email',
                                    'label' => 'Email Address',
                                    'description' => null,
                                    'placeholder' => null,
                                    'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                    'settings' => FormFieldSettingsData::from([]),
                                    'visibilityConditions' => [],
                                    'width' => '100',
                                    'sortOrder' => 0,
                                    'active' => true,
                                    'options' => new DataCollection(FormFieldOptionData::class, []),
                                ]),
                            ],
                        ]),
                    ],
                ]),
            ]);

            $submission = FormSubmission::factory()->create([
                'form_id' => $form->id,
                'user_id' => $user->id,
                'data' => [
                    'email-field' => 'user@example.com',
                ],
            ]);

            // Process the listener manually since we're using Event::fake()
            $listener = new SendFormNotifications;
            $listener->handle(new FormSubmitted($form, $submission));

            // Assert auto-response email was sent
            Mail::assertSent(FormSubmissionAutoResponse::class, function ($mail) use ($form, $submission): bool {
                return $mail->form->id === $form->id
                    && $mail->submission->id === $submission->id
                    && $mail->hasTo('user@example.com');
            });
        });

        it('does not send auto-response when email field is missing', function (): void {
            $form = Form::factory()->create([
                'notification_config' => NotificationConfigData::from([
                    'enabled' => true,
                    'channels' => ['email'],
                    'sendAutoResponse' => true,
                    'autoResponseEmailField' => 'email-field',
                    'autoResponseMessage' => 'Thank you!',
                ]),
            ]);

            $submission = FormSubmission::factory()->create([
                'form_id' => $form->id,
                'data' => [
                    'name' => 'John Doe', // No email field
                ],
            ]);

            $listener = new SendFormNotifications;
            $listener->handle(new FormSubmitted($form, $submission));

            Mail::assertNotSent(FormSubmissionAutoResponse::class);
        });

        it('does not send auto-response when feature is disabled', function (): void {
            // Disable auto-response email notifications
            config(['filaforms.features' => FeatureConfigurator::configure()
                ->disable(FilaFormsFeature::NOTIFICATIONS_EMAIL_AUTO_RESPONSE)]);
            Features::reset();

            $form = Form::factory()->create([
                'notification_config' => NotificationConfigData::from([
                    'enabled' => true,
                    'channels' => ['email'],
                    'sendAutoResponse' => true,
                    'autoResponseEmailField' => 'email-field',
                    'autoResponseMessage' => 'Thank you!',
                ]),
            ]);

            $submission = FormSubmission::factory()->create([
                'form_id' => $form->id,
                'data' => ['email-field' => 'user@example.com'],
            ]);

            $listener = new SendFormNotifications;
            $listener->handle(new FormSubmitted($form, $submission));

            Mail::assertNotSent(FormSubmissionAutoResponse::class);
        });
    });

    describe('App Notification User Selection', function (): void {
        it('configures app notification users correctly', function (int $userCount): void {
            // Create the specified number of users
            $users = User::factory()->count($userCount)->create();
            $userIds = $users->pluck('id')->toArray();

            $form = Form::factory()->create([
                'notification_config' => NotificationConfigData::from([
                    'enabled' => true,
                    'channels' => ['app'],
                    'appNotificationUsers' => $userIds,
                ]),
            ]);

            $submission = FormSubmission::factory()->create([
                'form_id' => $form->id,
                'data' => ['name' => 'Test Submission'],
            ]);

            $listener = new SendFormNotifications;
            $listener->handle(new FormSubmitted($form, $submission));

            // We can't easily test Filament notifications directly, but we can verify
            // the notification config stores the correct user IDs
            expect($form->notification_config->getAppNotificationUsers()->toArray())
                ->toEqual($userIds);
        })->with('user_count_scenarios');
    });

    describe('NotificationConfigData Enhancements', function (): void {
        it('validates auto-response configuration', function (array $config, bool $expectedResult): void {
            $notificationConfig = NotificationConfigData::from($config);
            expect($notificationConfig->shouldSendAutoResponse())->toBe($expectedResult);
        })->with('notification_validation_configs');

        it('handles app notification user selection', function (): void {
            $config = NotificationConfigData::from([
                'appNotificationUsers' => [1, 2, 3],
            ]);

            expect($config->getAppNotificationUsers()->toArray())->toEqual([1, 2, 3]);
        });

        it('filters out invalid user IDs', function (): void {
            $config = NotificationConfigData::from([
                'appNotificationUsers' => [1, 0, 2, null, 3], // 0 and null should be filtered
            ]);

            // array_filter removes falsy values including 0 and null, but preserves keys
            // so we get [0 => 1, 2 => 2, 4 => 3] which equals [1, 2, 3] after filtering
            $filtered = $config->getAppNotificationUsers();
            expect($filtered->values()->toArray())->toEqual([1, 2, 3]);
        });

        it('resolves custom admin subject template', function (): void {
            $config = NotificationConfigData::from([
                'customAdminSubject' => true,
                'adminSubjectTemplate' => 'New {form_name} submission on {domain}',
            ]);

            $form = Form::factory()->create(['name' => 'Contact Form']);
            $submission = FormSubmission::factory()->create(['form_id' => $form->id]);

            $subject = $config->getResolvedSubject($form, $submission);

            expect($subject)->toContain('Contact Form');
            expect($subject)->toContain('submission on');
        });

        it('falls back to default subject when custom subject is disabled', function (): void {
            $config = NotificationConfigData::from([
                'customAdminSubject' => false,
                'adminSubjectTemplate' => 'Custom subject',
            ]);

            $form = Form::factory()->create(['name' => 'Contact Form']);
            $submission = FormSubmission::factory()->create(['form_id' => $form->id]);

            $subject = $config->getResolvedSubject($form, $submission);

            expect($subject)->not->toBe('Custom subject');
            expect($subject)->toContain('Contact Form');
        });

        it('returns CC and BCC email collections', function (): void {
            $config = NotificationConfigData::from([
                'notifyCc' => ['cc1@example.com', 'cc2@example.com'],
                'notifyBcc' => ['bcc@example.com'],
            ]);

            expect($config->getCcEmails()->toArray())->toEqual(['cc1@example.com', 'cc2@example.com']);
            expect($config->getBccEmails()->toArray())->toEqual(['bcc@example.com']);
        });

        it('returns empty collections when CC/BCC not set', function (): void {
            $config = NotificationConfigData::from([]);

            expect($config->getCcEmails())->toBeEmpty();
            expect($config->getBccEmails())->toBeEmpty();
        });
    });

    describe('Notification Integration with Form Submission', function (): void {
        it('sends admin email with CC and BCC recipients', function (): void {
            $configurator = FeatureConfigurator::configure()
                ->enable(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN);
            Features::setConfigurator($configurator);

            $form = Form::factory()->create([
                'notification_config' => NotificationConfigData::from([
                    'enabled' => true,
                    'channels' => ['email'],
                    'adminEmails' => ['admin@example.com'],
                    'notifyCc' => ['cc@example.com'],
                    'notifyBcc' => ['bcc@example.com'],
                ]),
            ]);

            $submission = FormSubmission::factory()->create([
                'form_id' => $form->id,
                'data' => ['name' => 'Test'],
            ]);

            $listener = new SendFormNotifications;
            $listener->handle(new FormSubmitted($form, $submission));

            Mail::assertSent(FormSubmissionNotification::class, function ($mail): bool {
                return $mail->hasTo('admin@example.com')
                    && $mail->hasCc('cc@example.com')
                    && $mail->hasBcc('bcc@example.com');
            });
        });

        it('handles complete notification workflow', function (): void {
            // Enable all notification features for this test
            $configurator = FeatureConfigurator::configure()
                ->enable(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN)
                ->enable(FilaFormsFeature::NOTIFICATIONS_EMAIL_AUTO_RESPONSE)
                ->enable(FilaFormsFeature::NOTIFICATIONS_IN_APP);

            Features::setConfigurator($configurator);

            $adminUser = User::factory()->create();

            $form = Form::factory()->create([
                'notification_config' => NotificationConfigData::from([
                    'enabled' => true,
                    'channels' => ['email', 'app'],
                    'adminEmails' => ['admin@example.com'],
                    'appNotificationUsers' => [$adminUser->id],
                    'sendAutoResponse' => true,
                    'autoResponseEmailField' => 'email-field',
                    'autoResponseSubject' => 'Thank you!',
                    'autoResponseMessage' => 'We got your message.',
                ]),
                'form_schema' => FormSchemaData::from([
                    'sections' => [
                        FormSectionData::from([
                            'name' => 'Contact Information',
                            'code' => 'section-1',
                            'id' => 'section-1',
                            'description' => null,
                            'settings' => [],
                            'sortOrder' => 0,
                            'active' => true,
                            'fields' => [
                                FormFieldData::from([
                                    'id' => 'email-field',
                                    'code' => 'email-field',
                                    'type' => 'email',
                                    'label' => 'Email Address',
                                    'description' => null,
                                    'placeholder' => null,
                                    'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                    'settings' => FormFieldSettingsData::from([]),
                                    'visibilityConditions' => [],
                                    'width' => '100',
                                    'sortOrder' => 0,
                                    'active' => true,
                                    'options' => new DataCollection(FormFieldOptionData::class, []),
                                ]),
                            ],
                        ]),
                    ],
                ]),
            ]);

            $submission = FormSubmission::factory()->create([
                'form_id' => $form->id,
                'data' => [
                    'email-field' => 'customer@example.com',
                ],
            ]);

            $listener = new SendFormNotifications;
            $listener->handle(new FormSubmitted($form, $submission));

            // Verify admin notification email was sent
            Mail::assertSent(FormSubmissionNotification::class);

            // Verify auto-response email was sent
            Mail::assertSent(FormSubmissionAutoResponse::class);

            // Verify configuration is working
            expect($form->notification_config->shouldSendEmail())->toBeTrue();
            expect($form->notification_config->shouldSendApp())->toBeTrue();
            expect($form->notification_config->shouldSendAutoResponse())->toBeTrue();
        });
    });

    describe('Reply-To from Submitter Email', function (): void {
        it('sets reply-to from submitter email field', function (): void {
            $form = Form::factory()->create([
                'notification_config' => NotificationConfigData::from([
                    'enabled' => true,
                    'channels' => ['email'],
                    'adminEmails' => ['admin@example.com'],
                ]),
                'form_schema' => FormSchemaData::from([
                    'sections' => [
                        FormSectionData::from([
                            'name' => 'Contact',
                            'code' => 'section-1',
                            'id' => 'section-1',
                            'description' => null,
                            'settings' => [],
                            'sortOrder' => 0,
                            'active' => true,
                            'fields' => [
                                FormFieldData::from([
                                    'id' => 'email-field',
                                    'code' => 'contact_email',
                                    'type' => 'email',
                                    'label' => 'Email',
                                    'description' => null,
                                    'placeholder' => null,
                                    'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                    'settings' => FormFieldSettingsData::from([]),
                                    'options' => new DataCollection(FormFieldOptionData::class, []),
                                    'width' => '100',
                                    'sortOrder' => 0,
                                    'active' => true,
                                ]),
                            ],
                        ]),
                    ],
                ]),
            ]);

            $submission = FormSubmission::factory()->create([
                'form_id' => $form->id,
                'data' => [
                    'custom_fields' => [
                        'contact_email' => 'submitter@example.com',
                    ],
                ],
            ]);

            $mailable = new FormSubmissionNotification($form, $submission);
            $envelope = $mailable->envelope();

            expect($envelope->replyTo)->toHaveCount(1)
                ->and($envelope->replyTo[0]->address)->toBe('submitter@example.com');
        });

        it('does not set reply-to when no email field exists', function (): void {
            $form = Form::factory()->create([
                'notification_config' => NotificationConfigData::from([
                    'enabled' => true,
                    'channels' => ['email'],
                    'adminEmails' => ['admin@example.com'],
                ]),
                'form_schema' => FormSchemaData::from([
                    'sections' => [
                        FormSectionData::from([
                            'name' => 'Feedback',
                            'code' => 'section-1',
                            'id' => 'section-1',
                            'description' => null,
                            'settings' => [],
                            'sortOrder' => 0,
                            'active' => true,
                            'fields' => [
                                FormFieldData::from([
                                    'id' => 'name-field',
                                    'code' => 'name',
                                    'type' => 'text',
                                    'label' => 'Name',
                                    'description' => null,
                                    'placeholder' => null,
                                    'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                    'settings' => FormFieldSettingsData::from([]),
                                    'options' => new DataCollection(FormFieldOptionData::class, []),
                                    'width' => '100',
                                    'sortOrder' => 0,
                                    'active' => true,
                                ]),
                            ],
                        ]),
                    ],
                ]),
            ]);

            $submission = FormSubmission::factory()->create([
                'form_id' => $form->id,
                'data' => ['custom_fields' => ['name' => 'John']],
            ]);

            $mailable = new FormSubmissionNotification($form, $submission);
            $envelope = $mailable->envelope();

            expect($envelope->replyTo)->toBeEmpty();
        });

        it('does not set reply-to when submitted email is invalid', function (): void {
            $form = Form::factory()->create([
                'notification_config' => NotificationConfigData::from([
                    'enabled' => true,
                    'channels' => ['email'],
                    'adminEmails' => ['admin@example.com'],
                ]),
                'form_schema' => FormSchemaData::from([
                    'sections' => [
                        FormSectionData::from([
                            'name' => 'Contact',
                            'code' => 'section-1',
                            'id' => 'section-1',
                            'description' => null,
                            'settings' => [],
                            'sortOrder' => 0,
                            'active' => true,
                            'fields' => [
                                FormFieldData::from([
                                    'id' => 'email-field',
                                    'code' => 'contact_email',
                                    'type' => 'email',
                                    'label' => 'Email',
                                    'description' => null,
                                    'placeholder' => null,
                                    'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                    'settings' => FormFieldSettingsData::from([]),
                                    'options' => new DataCollection(FormFieldOptionData::class, []),
                                    'width' => '100',
                                    'sortOrder' => 0,
                                    'active' => true,
                                ]),
                            ],
                        ]),
                    ],
                ]),
            ]);

            $submission = FormSubmission::factory()->create([
                'form_id' => $form->id,
                'data' => [
                    'custom_fields' => [
                        'contact_email' => 'not-an-email',
                    ],
                ],
            ]);

            $mailable = new FormSubmissionNotification($form, $submission);
            $envelope = $mailable->envelope();

            expect($envelope->replyTo)->toBeEmpty();
        });

        it('handles null submission data without errors', function (): void {
            $form = Form::factory()->create([
                'notification_config' => NotificationConfigData::from([
                    'enabled' => true,
                    'channels' => ['email'],
                    'adminEmails' => ['admin@example.com'],
                ]),
                'form_schema' => FormSchemaData::from([
                    'sections' => [
                        FormSectionData::from([
                            'name' => 'Contact',
                            'code' => 'section-1',
                            'id' => 'section-1',
                            'description' => null,
                            'settings' => [],
                            'sortOrder' => 0,
                            'active' => true,
                            'fields' => [
                                FormFieldData::from([
                                    'id' => 'email-field',
                                    'code' => 'contact_email',
                                    'type' => 'email',
                                    'label' => 'Email',
                                    'description' => null,
                                    'placeholder' => null,
                                    'validationRules' => new DataCollection(ValidationRuleData::class, []),
                                    'settings' => FormFieldSettingsData::from([]),
                                    'options' => new DataCollection(FormFieldOptionData::class, []),
                                    'width' => '100',
                                    'sortOrder' => 0,
                                    'active' => true,
                                ]),
                            ],
                        ]),
                    ],
                ]),
            ]);

            $submission = FormSubmission::factory()->create([
                'form_id' => $form->id,
                'data' => null,
            ]);

            $mailable = new FormSubmissionNotification($form, $submission);
            $envelope = $mailable->envelope();

            expect($envelope->replyTo)->toBeEmpty();
        });
    });
});
