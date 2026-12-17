<?php

declare(strict_types=1);
use FilaForms\Core\Filament\Pages\ViewTemplate;
use FilaForms\Core\Livewire\LiveFormPreview;
use FilaForms\Core\Livewire\TemplatePreview;
use FilaForms\Core\Livewire\TemplatesList;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Services\FieldTypeManager;
use FilaForms\Core\Support\FormTemplates;
use FilaForms\Core\Tests\Fixtures\Models\User;
use Livewire\Livewire;

mutates(FormTemplates::class);

function templateDataset(): array
{
    $dataset = [];

    foreach (FormTemplates::getTemplates() as $key => $template) {
        $dataset[$template['name']] = [$key, $template];
    }

    return $dataset;
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

// ---------------------------------------------------------------------------
// Structure & Categories
// ---------------------------------------------------------------------------

describe('Template Structure and Categories', function (): void {
    it('has exactly 13 categories', function (): void {
        $categories = array_keys(FormTemplates::getTemplatesByCategory());

        expect($categories)->toHaveCount(13)
            ->toContain('Contact', 'Lead Generation', 'Registration', 'Feedback & Surveys', 'HR & Recruitment', 'Orders & Booking', 'Support', 'Nonprofit', 'Education', 'Healthcare', 'Real Estate', 'Legal', 'Agency & Freelance');
    });

    it('has at least eight templates in every category', function (): void {
        foreach (FormTemplates::getTemplatesByCategory() as $category => $templates) {
            expect(count($templates))->toBeGreaterThanOrEqual(8, sprintf("Category '%s' looks thin", $category));
        }
    });

    it('demonstrates every registered field type across the library', function (): void {
        $usedTypes = [];

        foreach (FormTemplates::getTemplates() as $template) {
            foreach ($template['sections'] as $section) {
                foreach ($section['fields'] as $field) {
                    $usedTypes[$field['type']] = true;
                }
            }
        }

        $registeredTypes = app(FieldTypeManager::class)->all()->pluck('key')->all();

        expect(array_diff($registeredTypes, array_keys($usedTypes)))->toBe([]);
    });

    it('returns null for non-existent templates', function (): void {
        expect(FormTemplates::getTemplate('non-existent-template'))->toBeNull();
    });

    it('has at least one template per category', function (): void {
        foreach (FormTemplates::getTemplatesByCategory() as $category => $templates) {
            expect($templates)->toBeArray()
                ->and(count($templates))->toBeGreaterThan(0, sprintf("Category '%s' has no templates", $category));
        }
    });
});

// ---------------------------------------------------------------------------
// Schema Validation — every template produces a valid schema
// ---------------------------------------------------------------------------

describe('Template Schema Validation', function (): void {
    it('produces a valid schema array', function (string $key, array $template): void {
        $schema = FormTemplates::toFormSchemaArray($key);

        expect($schema)->toBeArray()
            ->toHaveKey('schema')
            ->and($schema['schema'])->toHaveKey('sections')
            ->and($schema['schema']['sections'])->toBeArray()
            ->toHaveCount(count($template['sections']));

        foreach ($schema['schema']['sections'] as $sectionIndex => $section) {
            expect($section)
                ->toHaveKeys(['name', 'code', 'active', 'fields'])
                ->and($section['fields'])->toBeArray()
                ->toHaveCount(count($template['sections'][$sectionIndex]['fields']));

            foreach ($section['fields'] as $field) {
                expect($field)
                    ->toHaveKeys(['id', 'label', 'type', 'code', 'active', 'width'])
                    ->and($field['id'])->toBeString()->not->toBeEmpty()
                    ->and($field['type'])->toBeString()->not->toBeEmpty()
                    ->and($field['label'])->toBeString()->not->toBeEmpty();
            }
        }
    })->with(templateDataset());
});

// ---------------------------------------------------------------------------
// Form Rendering — LiveFormPreview actually renders each template
// ---------------------------------------------------------------------------

describe('Template Form Rendering', function (): void {
    it('renders all form fields in LiveFormPreview', function (string $key, array $template): void {
        $schema = FormTemplates::toFormSchemaArray($key);

        $component = Livewire::test(LiveFormPreview::class, ['formSchema' => $schema]);

        $component->assertOk();

        foreach ($template['sections'] as $section) {
            foreach ($section['fields'] as $field) {
                $component->assertSee($field['label']);
            }
        }
    })->with(templateDataset());

    it('renders section headings in LiveFormPreview', function (string $key, array $template): void {
        $schema = FormTemplates::toFormSchemaArray($key);

        $component = Livewire::test(LiveFormPreview::class, ['formSchema' => $schema]);

        foreach ($template['sections'] as $section) {
            $component->assertSee($section['name']);
        }
    })->with(templateDataset());
});

// ---------------------------------------------------------------------------
// ViewTemplate Page
// ---------------------------------------------------------------------------

describe('ViewTemplate Page', function (): void {
    it('renders the template preview page', function (string $key, array $template): void {
        Livewire::test(ViewTemplate::class, ['key' => $key])
            ->assertOk()
            ->assertSee($template['name']);
    })->with(templateDataset());

    it('redirects to templates list for unknown key', function (): void {
        Livewire::test(ViewTemplate::class, ['key' => 'nonexistent'])
            ->assertRedirect();
    });
});

// ---------------------------------------------------------------------------
// Template Application — creating forms from templates
// ---------------------------------------------------------------------------

describe('Template Application', function (): void {
    it('creates a form with correct sections and field counts', function (string $key, array $template): void {
        Livewire::test(TemplatePreview::class, ['templateKey' => $key])
            ->call('useTemplate');

        $form = Form::query()->where('name', $template['name'])->first();

        expect($form)->not->toBeNull()
            ->and($form->active)->toBeTrue()
            ->and($form->form_schema)->not->toBeNull()
            ->and($form->form_schema->sections)->toHaveCount(count($template['sections']));

        foreach ($template['sections'] as $index => $expectedSection) {
            $actualSection = $form->form_schema->sections->toCollection()->get($index);

            expect($actualSection->name)->toBe($expectedSection['name'])
                ->and($actualSection->fields)->toHaveCount(count($expectedSection['fields']));
        }
    })->with(templateDataset());

    it('generates unique slugs for duplicate template usage', function (): void {
        Livewire::test(TemplatePreview::class, ['templateKey' => 'contact-form'])
            ->call('useTemplate');

        Livewire::test(TemplatePreview::class, ['templateKey' => 'contact-form'])
            ->call('useTemplate');

        $forms = Form::query()->where('name', 'Contact Form')->get();

        expect($forms)->toHaveCount(2)
            ->and($forms[0]->slug)->not->toBe($forms[1]->slug);
    });

    it('generates unique field codes at different times', function (): void {
        $sections1 = FormTemplates::applyTemplate('contact-form', 'form-1');
        $this->travel(2)->seconds();
        $sections2 = FormTemplates::applyTemplate('contact-form', 'form-2');

        $codes1 = collect($sections1)->flatMap(fn (array $s): array => array_column($s['fields'], 'code'));
        $codes2 = collect($sections2)->flatMap(fn (array $s): array => array_column($s['fields'], 'code'));

        expect($codes1->toArray())->not->toEqual($codes2->toArray());
    });
});

// ---------------------------------------------------------------------------
// ListTemplates Page
// ---------------------------------------------------------------------------

describe('ListTemplates Page', function (): void {
    it('renders the templates list page', function (): void {
        Livewire::test(TemplatesList::class)
            ->assertOk()
            ->assertSee('Contact Form')
            ->assertSee('Quote Request Form');
    });

    it('filters templates by category', function (): void {
        Livewire::test(TemplatesList::class)
            ->set('activeCategory', 'Contact')
            ->assertSee('Contact Form')
            ->assertDontSee('Quote Request Form');
    });

    it('searches templates by name', function (): void {
        Livewire::test(TemplatesList::class)
            ->set('search', 'Quote')
            ->assertSee('Quote Request Form')
            ->assertDontSee('Contact Form');
    });
});

// ---------------------------------------------------------------------------
// Rich Templates — validation, defaults, experience and notifications
// ---------------------------------------------------------------------------

describe('Rich Template Configuration', function (): void {
    it('carries parameterised validation rules onto fields', function (): void {
        $sections = FormTemplates::applyTemplate('sales-contact', 'form-1');

        $message = collect($sections)
            ->flatMap(fn (array $section): array => $section['fields'])
            ->first(fn (array $field): bool => str_starts_with($field['code'], 'message_'));

        expect($message['validationRules'])->toBe([
            ['name' => 'required', 'parameters' => []],
            ['name' => 'min', 'parameters' => ['20']],
        ]);
    });

    it('does not duplicate the required rule when it is also listed under validation', function (): void {
        $sections = FormTemplates::applyTemplate('contact-form', 'form-1');

        foreach ($sections as $section) {
            foreach ($section['fields'] as $field) {
                $names = array_column($field['validationRules'], 'name');

                expect($names)->toBe(array_unique($names));
            }
        }
    });

    it('carries field descriptions and defaults', function (): void {
        $sections = FormTemplates::applyTemplate('content-download', 'form-1');

        $fields = collect($sections)->flatMap(fn (array $section): array => $section['fields']);

        $subscribe = $fields->first(fn (array $field): bool => str_starts_with($field['code'], 'subscribe_'));
        $email = $fields->first(fn (array $field): bool => str_starts_with($field['code'], 'email_'));

        expect($subscribe['default'])->toBe(['1'])
            ->and($email['default'])->toBeNull();

        $described = collect(FormTemplates::applyTemplate('sales-contact', 'form-1'))
            ->flatMap(fn (array $section): array => $section['fields'])
            ->first(fn (array $field): bool => str_starts_with($field['code'], 'budget_'));

        expect($described['description'])->toBe('Helps us point you at the right plan');
    });

    it('applies template experience settings to the created form', function (): void {
        Livewire::test(TemplatePreview::class, ['templateKey' => 'legal-client-intake'])
            ->call('useTemplate');

        $form = Form::query()->where('name', 'Legal Client Intake')->firstOrFail();

        expect($form->settings->experience->displayMode->value)->toBe('wizard')
            ->and($form->settings->experience->submitButtonText)->toBe('Submit my enquiry')
            ->and($form->settings->experience->showProgressBar)->toBeTrue();
    });

    it('applies template notification settings to the created form', function (): void {
        Livewire::test(TemplatePreview::class, ['templateKey' => 'legal-client-intake'])
            ->call('useTemplate');

        $form = Form::query()->where('name', 'Legal Client Intake')->firstOrFail();

        expect($form->notification_config->enabled)->toBeTrue()
            ->and($form->notification_config->adminEmails)->toBe(['intake@example.com'])
            ->and($form->notification_config->sendAutoResponse)->toBeTrue()
            ->and($form->notification_config->autoResponseSubject)->toBe('We have received your enquiry');
    });

    it('links the auto-response email field to the code generated on save', function (): void {
        Livewire::test(TemplatePreview::class, ['templateKey' => 'legal-client-intake'])
            ->call('useTemplate');

        $form = Form::query()->where('name', 'Legal Client Intake')->firstOrFail();

        $linkedCode = $form->notification_config->autoResponseEmailField;

        $emailField = $form->getFormSchema()
            ->getAllFields()
            ->toCollection()
            ->first(fn ($field): bool => $field->type === 'email');

        expect($linkedCode)->not->toBeNull()
            ->and($linkedCode)->toBe($emailField->code)
            ->and($form->notification_config->shouldSendAutoResponse())->toBeTrue();
    });

    it('leaves forms without template notification settings untouched', function (): void {
        Livewire::test(TemplatePreview::class, ['templateKey' => 'nda-request'])
            ->call('useTemplate');

        $form = Form::query()->where('name', 'NDA Request Form')->firstOrFail();

        expect($form->notification_config->enabled)->toBeFalse()
            ->and($form->notification_config->autoResponseEmailField)->toBeNull();
    });

    it('lets extra form data override template notification settings', function (): void {
        $form = FormTemplates::createFormFromTemplate('legal-client-intake', [
            'notification_config' => ['enabled' => false],
        ]);

        expect($form->notification_config->enabled)->toBeFalse()
            ->and($form->notification_config->autoResponseEmailField)->toBeNull();
    });

    it('points every configured auto-response field at a real email field', function (): void {
        foreach (FormTemplates::getTemplates() as $key => $template) {
            $target = $template['notification_config']['auto_response_email_field'] ?? null;

            if ($target === null) {
                continue;
            }

            $field = collect($template['sections'])
                ->flatMap(fn (array $section): array => $section['fields'])
                ->first(fn (array $field): bool => $field['code'] === $target);

            expect($field)->not->toBeNull(sprintf('%s: %s not found', $key, $target))
                ->and($field['type'])->toBe('email', sprintf('%s: %s is not an email field', $key, $target));
        }
    });
});
