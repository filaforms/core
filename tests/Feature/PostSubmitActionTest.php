<?php

declare(strict_types=1);

use FilaForms\Core\Contracts\PostSubmitActionHandler;
use FilaForms\Core\Data\Experience\FormExperienceData;
use FilaForms\Core\Data\Experience\FormSettingsData;
use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Data\Schema\FormSectionData;
use FilaForms\Core\Enums\PostSubmitAction;
use FilaForms\Core\FieldTypes\BaseFieldType;
use FilaForms\Core\FieldTypes\FieldSchema;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Filament\Resources\FormResource\Pages\ViewForm;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Tests\Fixtures\Models\User;
use Filament\Forms\Components\TextInput;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

use function Pest\Livewire\livewire;

mutates(FormRenderer::class);

class CheckoutStubFieldType extends BaseFieldType
{
    public function configure(): FieldSchema
    {
        return FieldSchema::text()
            ->key('checkout-stub')
            ->label('Checkout')
            ->icon('heroicon-o-credit-card')
            ->formComponent(fn (FormFieldData $field): TextInput => TextInput::make('custom_fields.'.$field->code))
            ->postSubmissionComponent('filaforms::templates-list')
            ->scripts(['https://js.example.test/checkout.js']);
    }
}

test('FormExperienceData defaults to ShowMessage action', function (): void {
    $data = FormExperienceData::createDefault();

    expect($data->postSubmitAction)->toBe(PostSubmitAction::ShowMessage->value);
    expect($data->shouldShowMessage())->toBeTrue();
    expect($data->shouldRedirect())->toBeFalse();
});

test('FormExperienceData shouldRedirect requires both action and URL', function (): void {
    $data = new FormExperienceData(
        postSubmitAction: PostSubmitAction::Redirect->value,
    );

    expect($data->shouldRedirect())->toBeFalse();

    $data = new FormExperienceData(
        redirectUrl: 'https://example.com/thanks',
        postSubmitAction: PostSubmitAction::Redirect->value,
    );

    expect($data->shouldRedirect())->toBeTrue();
});

test('FormExperienceData shouldShowMessage returns false for Redirect action', function (): void {
    $data = new FormExperienceData(
        redirectUrl: 'https://example.com/thanks',
        postSubmitAction: PostSubmitAction::Redirect->value,
    );

    expect($data->shouldShowMessage())->toBeFalse();
});

test('form submission dispatches redirect URL when action is Redirect', function (): void {
    $form = Form::factory()->create([
        'active' => true,
        'settings' => new FormSettingsData(
            experience: new FormExperienceData(
                redirectUrl: 'https://example.com/thanks',
                postSubmitAction: PostSubmitAction::Redirect->value,
            ),
        ),
    ]);

    Livewire::test(FormRenderer::class, ['formRecord' => $form])
        ->call('submit')
        ->assertDispatched('form-submitted', ['success' => true, 'redirect' => 'https://example.com/thanks']);
});

test('form submission dispatches null redirect when action is ShowMessage', function (): void {
    $form = Form::factory()->create([
        'active' => true,
        'settings' => new FormSettingsData(
            experience: new FormExperienceData(
                redirectUrl: 'https://example.com/thanks',
                postSubmitAction: PostSubmitAction::ShowMessage->value,
            ),
        ),
    ]);

    Livewire::test(FormRenderer::class, ['formRecord' => $form])
        ->call('submit')
        ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);
});

test('admin form hides success message when post submit action is Redirect', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $form = Form::factory()->create([
        'user_id' => $user->id,
        'settings' => new FormSettingsData(
            experience: new FormExperienceData(
                redirectUrl: 'https://example.com/thanks',
                postSubmitAction: PostSubmitAction::Redirect->value,
            ),
        ),
    ]);

    livewire(ViewForm::class, ['record' => $form->getRouteKey()])
        ->mountAction('edit')
        ->assertFormFieldHidden('settings.experience.success_message')
        ->assertFormFieldVisible('settings.experience.redirect_url');
});

test('admin form shows success message when post submit action is ShowMessage', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $form = Form::factory()->create([
        'user_id' => $user->id,
        'settings' => new FormSettingsData(
            experience: new FormExperienceData(
                postSubmitAction: PostSubmitAction::ShowMessage->value,
            ),
        ),
    ]);

    livewire(ViewForm::class, ['record' => $form->getRouteKey()])
        ->mountAction('edit')
        ->assertFormFieldVisible('settings.experience.success_message')
        ->assertFormFieldHidden('settings.experience.redirect_url');
});

// --- Custom post-submit action tests ---

test('registers a custom post-submit action on the plugin', function (): void {
    $handler = new class implements PostSubmitActionHandler
    {
        public function key(): string
        {
            return 'custom_redirect';
        }

        public function label(): string
        {
            return 'Custom Redirect';
        }

        public function formSchema(): array
        {
            return [];
        }

        public function resolveRedirectUrl(FormExperienceData $exp): string
        {
            return 'https://example.com/'.$exp->redirectActionData;
        }
    };

    $plugin = FilaFormsPlugin::make();
    $plugin->registerPostSubmitAction($handler);

    expect($plugin->getPostSubmitActions())->toHaveKey('custom_redirect');
    expect($plugin->getPostSubmitActions()['custom_redirect'])->toBe($handler);
});

test('detects custom action and its flags correctly', function (): void {
    $experience = FormExperienceData::from([
        'post_submit_action' => 'custom_redirect',
        'redirect_action_data' => '42',
    ]);

    expect($experience->isCustomAction())->toBeTrue();
    expect($experience->shouldShowMessage())->toBeFalse();
    expect($experience->shouldRedirect())->toBeFalse();
});

test('identifies built-in actions as non-custom', function (): void {
    $experience = FormExperienceData::from([
        'post_submit_action' => 'show_message',
    ]);

    expect($experience->isCustomAction())->toBeFalse();
    expect($experience->shouldShowMessage())->toBeTrue();

    $experience = FormExperienceData::from([
        'post_submit_action' => 'redirect',
    ]);

    expect($experience->isCustomAction())->toBeFalse();
});

test('custom action handler resolves redirect URL using experience data', function (): void {
    $handler = new class implements PostSubmitActionHandler
    {
        public function key(): string
        {
            return 'cms_page';
        }

        public function label(): string
        {
            return 'CMS Page';
        }

        public function formSchema(): array
        {
            return [];
        }

        public function resolveRedirectUrl(FormExperienceData $exp): string
        {
            return 'https://example.com/page/'.$exp->redirectActionData;
        }
    };

    $experience = FormExperienceData::from([
        'post_submit_action' => 'cms_page',
        'redirect_action_data' => 'about-us',
    ]);

    expect($handler->resolveRedirectUrl($experience))->toBe('https://example.com/page/about-us');
});

test('plugin returns empty array when no post-submit actions registered', function (): void {
    $plugin = new FilaFormsPlugin;

    expect($plugin->getPostSubmitActions())->toBe([]);
});

test('the post-submission state cannot be set from the browser', function (string $property, mixed $value): void {
    $form = Form::factory()->create();

    Livewire::test(FormRenderer::class, ['formRecord' => $form])
        ->set($property, $value);
})->with([
    'component' => ['postSubmissionComponent', 'filaforms::form-builder'],
    'submission id' => ['pendingPaymentSubmissionId', '01JABCDEFGHJKMNPQRSTVWXYZ0'],
    'scripts' => ['postSubmissionScripts', ['https://evil.example.test/x.js']],
])->throws(CannotUpdateLockedPropertyException::class);

test('a checkout field still opens its post-submission component and finishes on payment-completed', function (): void {
    FilaFormsPlugin::get()->registerFieldTypes([CheckoutStubFieldType::class]);
    app()->forgetScopedInstances();

    $form = Form::factory()->active()->create([
        'form_schema' => FormSchemaData::from([
            'sections' => [
                FormSectionData::from([
                    'name' => 'Payment',
                    'code' => 'payment',
                    'fields' => [FormFieldData::from(makeFieldArray(['code' => 'amount', 'type' => 'checkout-stub']))],
                ]),
            ],
        ]),
    ]);

    $component = Livewire::test(FormRenderer::class, ['formRecord' => $form])
        ->set('data.custom_fields.amount', '25')
        ->call('submit')
        ->assertSet('postSubmissionComponent', 'filaforms::templates-list')
        ->assertSet('postSubmissionScripts', ['https://js.example.test/checkout.js']);

    $submissionId = $form->submissions()->sole()->getKey();
    $component->assertSet('pendingPaymentSubmissionId', $submissionId);

    $component->dispatch('payment-completed', submissionId: $submissionId)
        ->assertSet('pendingPaymentSubmissionId', null)
        ->assertSet('postSubmissionComponent', null)
        ->assertDispatched('form-submitted', ['success' => true, 'redirect' => null]);
});
