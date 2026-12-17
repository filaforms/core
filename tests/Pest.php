<?php

declare(strict_types=1);

/**
 * Testing Trophy Architecture
 *
 * Layer 0: Static Analysis (PHPStan L6, Pint, Rector, Type Coverage)
 * Layer 1: Architecture Tests (tests/Arch/)
 * Layer 2: Smoke Tests (tests/Smoke/)
 * Layer 3: Feature Tests (tests/Feature/) + Unit Tests (tests/Unit/)
 * Layer 4: Browser Tests (tests/Browser/)
 */

use FilaForms\Core\Data\Fields\FormFieldData;
use FilaForms\Core\Data\Fields\FormFieldOptionData;
use FilaForms\Core\Data\Fields\FormFieldSettingsData;
use FilaForms\Core\Data\Fields\ValidationRuleData;
use FilaForms\Core\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Pest\Browser\Playwright\Playwright;
use Spatie\LaravelData\DataCollection;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Smoke', 'Browser');

pest()->extend(TestCase::class)
    ->in('Unit');

if (class_exists(Playwright::class)) {
    Playwright::setTimeout(30_000);
}

pest()->beforeEach(function (): void {
    if (! Route::has('login')) {
        Route::get('/login', fn (): Response => response('login page'))->name('login');
    }
})->in('Feature');

function makeFieldArray(array $overrides = []): array
{
    return array_merge([
        'id' => 'fld_test',
        'code' => 'test_field',
        'type' => 'text',
        'label' => 'Test',
        'description' => null,
        'placeholder' => null,
        'validationRules' => [],
        'settings' => [
            'visible_in_list' => true,
            'visible_in_view' => true,
            'encrypted' => false,
        ],
        'options' => [],
        'visibility' => null,
        'width' => '100',
        'sortOrder' => 0,
        'active' => true,
    ], $overrides);
}

function makeFieldData(string $type, ?array $default = null, array $options = []): FormFieldData
{
    return new FormFieldData(
        id: 'fld_test',
        code: 'test',
        type: $type,
        label: 'Test',
        description: null,
        placeholder: null,
        validationRules: new DataCollection(ValidationRuleData::class, []),
        settings: new FormFieldSettingsData,
        options: new DataCollection(
            FormFieldOptionData::class,
            collect($options)->map(fn ($v, $i): FormFieldOptionData => new FormFieldOptionData(value: $v, label: ucfirst($v), sortOrder: $i))->all(),
        ),
        default: $default,
    );
}
