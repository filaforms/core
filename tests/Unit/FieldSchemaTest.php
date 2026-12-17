<?php

declare(strict_types=1);

use FilaForms\Core\FieldTypes\FieldSchema;
use Filament\Schemas\Components\Utilities\Set;

mutates(FieldSchema::class);

it('stores postSubmissionComponent on FieldTypeData', function (): void {
    $data = FieldSchema::string()
        ->key('test')
        ->label('Test')
        ->icon('heroicon-o-star')
        ->postSubmissionComponent('my-app.checkout-component')
        ->data();

    expect($data->postSubmissionComponent)->toBe('my-app.checkout-component');
});

it('defaults postSubmissionComponent to null', function (): void {
    $data = FieldSchema::string()
        ->key('test')
        ->label('Test')
        ->icon('heroicon-o-star')
        ->data();

    expect($data->postSubmissionComponent)->toBeNull();
});

it('stores scripts array on FieldTypeData', function (): void {
    $data = FieldSchema::string()
        ->key('test')
        ->label('Test')
        ->icon('heroicon-o-star')
        ->scripts(['https://js.stripe.com/v3/', '/custom.js'])
        ->data();

    expect($data->scripts)->toBe(['https://js.stripe.com/v3/', '/custom.js']);
});

it('defaults scripts to empty array', function (): void {
    $data = FieldSchema::string()
        ->key('test')
        ->label('Test')
        ->icon('heroicon-o-star')
        ->data();

    expect($data->scripts)->toBe([]);
});

it('stores onFieldTypeSelected callback on FieldTypeData', function (): void {
    $callback = function (Set $set): void {
        $set('settings.additional.currency', 'USD');
    };

    $data = FieldSchema::string()
        ->key('test')
        ->label('Test')
        ->icon('heroicon-o-star')
        ->onFieldTypeSelected($callback)
        ->data();

    expect($data->onFieldTypeSelected)->toBe($callback);
});

it('defaults onFieldTypeSelected to null', function (): void {
    $data = FieldSchema::string()
        ->key('test')
        ->label('Test')
        ->icon('heroicon-o-star')
        ->data();

    expect($data->onFieldTypeSelected)->toBeNull();
});
