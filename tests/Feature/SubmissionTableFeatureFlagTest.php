<?php

declare(strict_types=1);

use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;
use FilaForms\Core\Filament\Resources\FormResource\RelationManagers\SubmissionsRelationManager;
use FilaForms\Core\Filament\Resources\FormResource\Tables\SubmissionsTable;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Tests\Fixtures\Models\User;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

mutates(SubmissionsTable::class);

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());

    $this->form = Form::factory()->create();
    $this->submission = FormSubmission::factory()->create([
        'form_id' => $this->form->id,
        'data' => ['custom_fields' => ['name' => 'Test']],
    ]);
});

afterEach(function (): void {
    Features::reset();
});

function submissionRelationManager(): Testable
{
    return Livewire::test(SubmissionsRelationManager::class, [
        'ownerRecord' => test()->form,
        'pageClass' => 'test',
    ]);
}

it('renders table with view action when feature flag is off', function (): void {
    Features::setConfigurator(
        FeatureConfigurator::configure()
    );

    submissionRelationManager()
        ->assertSuccessful()
        ->assertTableActionExists('view');
});

it('renders table with view action when feature flag is on', function (): void {
    Features::setConfigurator(
        FeatureConfigurator::configure()->enable(FilaFormsFeature::SUBMISSION_DETAIL_PAGE)
    );

    submissionRelationManager()
        ->assertSuccessful()
        ->assertTableActionExists('view');
});

it('opens slide-over modal when feature flag is off', function (): void {
    Features::setConfigurator(
        FeatureConfigurator::configure()
    );

    submissionRelationManager()
        ->mountTableAction('view', $this->submission)
        ->assertSuccessful();
});

it('always has copy submission ID action regardless of flag', function (): void {
    Features::setConfigurator(
        FeatureConfigurator::configure()
    );

    submissionRelationManager()
        ->assertTableActionExists('copySubmissionId');
});

it('always has delete action regardless of flag', function (): void {
    Features::setConfigurator(
        FeatureConfigurator::configure()->enable(FilaFormsFeature::SUBMISSION_DETAIL_PAGE)
    );

    submissionRelationManager()
        ->assertTableActionExists('delete');
});

it('has copy and delete actions when feature flag is off', function (): void {
    Features::setConfigurator(
        FeatureConfigurator::configure()
    );

    submissionRelationManager()
        ->assertTableActionExists('copySubmissionId')
        ->assertTableActionExists('delete');
});
