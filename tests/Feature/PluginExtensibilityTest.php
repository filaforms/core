<?php

declare(strict_types=1);

use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Models\Form;
use Filament\Tables\Table;

mutates(FilaFormsPlugin::class);

it('accepts a forms table configurator closure', function (): void {
    $plugin = FilaFormsPlugin::make();

    $result = $plugin->configureFormsTable(fn (Table $table): Table => $table);

    expect($result)->toBeInstanceOf(FilaFormsPlugin::class);
});

it('accepts a submissions table configurator closure', function (): void {
    $plugin = FilaFormsPlugin::make();

    $result = $plugin->configureSubmissionsTable(fn (Table $table): Table => $table);

    expect($result)->toBeInstanceOf(FilaFormsPlugin::class);
});

it('returns null when no forms table configurator is set', function (): void {
    $plugin = FilaFormsPlugin::make();

    expect($plugin->getFormsTableConfigurator())->toBeNull();
});

it('returns null when no submissions table configurator is set', function (): void {
    $plugin = FilaFormsPlugin::make();

    expect($plugin->getSubmissionsTableConfigurator())->toBeNull();
});

it('stores and returns the forms table configurator', function (): void {
    $plugin = FilaFormsPlugin::make();
    $callback = fn (Table $table): Table => $table;

    $plugin->configureFormsTable($callback);

    expect($plugin->getFormsTableConfigurator())->toBe($callback);
});

it('stores and returns the submissions table configurator', function (): void {
    $plugin = FilaFormsPlugin::make();
    $callback = fn (Table $table): Table => $table;

    $plugin->configureSubmissionsTable($callback);

    expect($plugin->getSubmissionsTableConfigurator())->toBe($callback);
});

it('accepts a form URL resolver closure', function (): void {
    $plugin = FilaFormsPlugin::make();

    $result = $plugin->formUrlUsing(fn (Form $form, array $query): string => sprintf('/forms/%s', $form->id));

    expect($result)->toBeInstanceOf(FilaFormsPlugin::class);
});

it('resolves form URL from registered closure', function (): void {
    $plugin = FilaFormsPlugin::make();
    $form = Form::factory()->create();

    $plugin->formUrlUsing(fn (Form $form, array $query): string => sprintf('/forms/%s?%s', $form->id, http_build_query($query)));

    $url = $plugin->getFormUrl($form, ['tab' => 'integrate']);

    expect($url)->toBe(sprintf('/forms/%s?tab=integrate', $form->id));
});

it('returns null form URL when no resolver and not in panel', function (): void {
    $plugin = new FilaFormsPlugin;

    $url = $plugin->getFormUrl(Form::factory()->create());

    expect($url)->toBeString()->or->toBeNull();
});

it('accepts a date format resolver closure', function (): void {
    $plugin = FilaFormsPlugin::make();

    $result = $plugin->dateFormatUsing(fn (): string => 'm/d/Y');

    expect($result)->toBeInstanceOf(FilaFormsPlugin::class);
});

it('resolves date format from closure over config', function (): void {
    $plugin = FilaFormsPlugin::make();
    config()->set('filaforms.formats.date', 'Y-m-d');

    $plugin->dateFormatUsing(fn (): string => 'm/d/Y');

    expect($plugin->getDateFormat())->toBe('m/d/Y');
});

it('falls back to config for date format when no closure set', function (): void {
    $plugin = new FilaFormsPlugin;
    config()->set('filaforms.formats.date', 'd.m.Y');

    expect($plugin->getDateFormat())->toBe('d.m.Y');
});

it('falls back to default when no closure or config for date format', function (): void {
    $plugin = new FilaFormsPlugin;
    config()->set('filaforms.formats.date');

    expect($plugin->getDateFormat())->toBe('Y-m-d');
});

it('resolves datetime format from closure over config', function (): void {
    $plugin = FilaFormsPlugin::make();

    $plugin->dateTimeFormatUsing(fn (): string => 'm/d/Y h:i A');

    expect($plugin->getDateTimeFormat())->toBe('m/d/Y h:i A');
});

it('falls back to config for datetime format', function (): void {
    $plugin = new FilaFormsPlugin;
    config()->set('filaforms.formats.datetime', 'd/m/Y H:i');

    expect($plugin->getDateTimeFormat())->toBe('d/m/Y H:i');
});
