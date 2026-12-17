<?php

declare(strict_types=1);

use FilaForms\Core\Data\Experience\NotificationConfigData;
use FilaForms\Core\Enums\DisplayMode;
use FilaForms\Core\Enums\FormLayout;
use FilaForms\Core\Enums\PostSubmitAction;
use FilaForms\Core\Filament\Resources\FormResource\Pages\ViewForm;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Schemas\FormSchema;
use FilaForms\Core\Tests\Fixtures\Models\User;
use Filament\Forms\Components\Select;

use function Pest\Livewire\livewire;

mutates(FormSchema::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    $this->form = Form::factory()->create([
        'user_id' => $this->user->id,
        'name' => 'Contact Form',
        'slug' => 'contact-form',
        'notification_config' => NotificationConfigData::from(['enabled' => false]),
    ]);
});

/**
 * @param  array<string, mixed>  $experience
 * @return array<string, mixed>
 */
function editFormSettingsData(array $experience = []): array
{
    return [
        'name' => 'Contact Form',
        'slug' => 'contact-form',
        'settings' => [
            'experience' => [
                'display_mode' => DisplayMode::SIMPLE->value,
                'form_layout' => FormLayout::Stacked->value,
                'post_submit_action' => PostSubmitAction::ShowMessage->value,
                ...$experience,
            ],
        ],
    ];
}

test('an emptied settings select is rejected by validation instead of casting null into the settings data', function (string $key): void {
    livewire(ViewForm::class, ['record' => $this->form->getRouteKey()])
        ->callAction('edit', data: editFormSettingsData([$key => null]))
        ->assertHasActionErrors(['settings.experience.'.$key => 'required']);

    $experience = $this->form->refresh()->settings->experience;

    expect($experience->displayMode)->toBe(DisplayMode::SIMPLE)
        ->and($experience->formLayout)->toBe(FormLayout::Stacked)
        ->and($experience->postSubmitAction)->toBe(PostSubmitAction::ShowMessage->value);
})->with([
    'display mode' => 'display_mode',
    'form layout' => 'form_layout',
    'post submit action' => 'post_submit_action',
]);

test('the settings selects offer no empty option to clear them with', function (string $statePath): void {
    $component = livewire(ViewForm::class, ['record' => $this->form->getRouteKey()])
        ->mountAction('edit')
        ->assertSchemaComponentExists(
            $statePath,
            checkComponentUsing: fn (Select $select): bool => $select->isRequired()
                && ! $select->canSelectPlaceholder(),
        );

    expect($component)->not->toBeNull();
})->with([
    'display mode' => 'settings.experience.display_mode',
    'form layout' => 'settings.experience.form_layout',
    'post submit action' => 'settings.experience.post_submit_action',
]);

test('a valid settings edit still saves', function (): void {
    livewire(ViewForm::class, ['record' => $this->form->getRouteKey()])
        ->callAction('edit', data: editFormSettingsData([
            'display_mode' => DisplayMode::WIZARD->value,
            'form_layout' => FormLayout::Horizontal->value,
        ]))
        ->assertHasNoActionErrors();

    $experience = $this->form->refresh()->settings->experience;

    expect($experience->displayMode)->toBe(DisplayMode::WIZARD)
        ->and($experience->formLayout)->toBe(FormLayout::Horizontal);
});
