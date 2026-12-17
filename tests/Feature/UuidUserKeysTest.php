<?php

declare(strict_types=1);

use FilaForms\Core\Actions\ProcessFormSubmissionAction;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FeatureSystem\FeatureConfigurator;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Support\Utils;
use FilaForms\Core\Tests\Fixtures\Models\UuidTeam;
use FilaForms\Core\Tests\Fixtures\Models\UuidUser;
use Illuminate\Support\Facades\Schema;

function remigrateFilaFormsSchema(): void
{
    Schema::dropIfExists('form_events');
    Schema::dropIfExists('form_submissions');
    Schema::dropIfExists('forms');

    $migration = require __DIR__.'/../../database/migrations/create_fila_forms_table.php';

    $migration->up();
}

function enableMultiTenancy(): void
{
    Features::setConfigurator(
        FeatureConfigurator::configure()->enable(FilaFormsFeature::MULTI_TENANCY),
    );
}

it('types the user foreign keys from the configured user model key type', function (): void {
    config(['auth.providers.users.model' => UuidUser::class]);

    remigrateFilaFormsSchema();

    expect(Schema::getColumnType('forms', 'user_id'))->toBe('varchar')
        ->and(Schema::getColumnType('form_submissions', 'user_id'))->toBe('varchar');
});

it('keeps bigint user foreign keys for an integer-keyed user model', function (): void {
    remigrateFilaFormsSchema();

    expect(Schema::getColumnType('forms', 'user_id'))->toBe('integer')
        ->and(Schema::getColumnType('form_submissions', 'user_id'))->toBe('integer');
});

it('types the tenant foreign key from the configured tenant model key type', function (): void {
    enableMultiTenancy();
    config(['filaforms.database.tenant_model' => UuidTeam::class]);

    remigrateFilaFormsSchema();

    expect(Schema::getColumnType('forms', Utils::getTenantKeyName()))->toBe('varchar');
});

it('leaves the tenant foreign key as a bigint when no tenant model is configured', function (): void {
    enableMultiTenancy();

    remigrateFilaFormsSchema();

    expect(Schema::getColumnType('forms', Utils::getTenantKeyName()))->toBe('integer');
});

it('stores a uuid user id on a submission', function (): void {
    config(['auth.providers.users.model' => UuidUser::class]);

    $user = UuidUser::factory()->create();
    $form = Form::factory()->create();

    $submission = app(ProcessFormSubmissionAction::class)->execute($form, ['name' => 'Test'], $user->getKey());

    expect($submission->user_id)->toBe($user->getKey())
        ->and($submission->session_fingerprint)->toBeNull()
        ->and($submission->user->is($user))->toBeTrue();
});

it('still fingerprints an anonymous submission when the user model uses uuids', function (): void {
    config(['auth.providers.users.model' => UuidUser::class]);

    $form = Form::factory()->create();

    $submission = app(ProcessFormSubmissionAction::class)->execute($form, ['name' => 'Test']);

    expect($submission->user_id)->toBeNull()
        ->and($submission->session_fingerprint)->not->toBeNull();
});

it('assigns the authenticated uuid user as the form owner', function (): void {
    config(['auth.providers.users.model' => UuidUser::class]);

    $user = UuidUser::factory()->create();
    $this->actingAs($user);

    $form = Form::create(['name' => 'Contact us']);

    expect($form->user_id)->toBe($user->getKey());
});
