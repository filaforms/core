<?php

declare(strict_types=1);

use FilaForms\Core\Components\Forms\ColorPickerComponent;
use FilaForms\Core\Components\Forms\CurrencyComponent;
use FilaForms\Core\Components\Forms\EmailComponent;
use FilaForms\Core\Components\Forms\MarkdownEditorComponent;
use FilaForms\Core\Components\Forms\PhoneComponent;
use FilaForms\Core\Components\Forms\RadioComponent;
use FilaForms\Core\Components\Forms\RichEditorComponent;
use FilaForms\Core\Components\Forms\SelectComponent;
use FilaForms\Core\Components\Forms\TextareaFormComponent;
use FilaForms\Core\Components\Forms\TextInputComponent;
use FilaForms\Core\Components\Forms\ToggleButtonsComponent;

dataset('scalar_components', [
    'select' => [SelectComponent::class,         'select',         ['qa'], ['qa', 'dev']],
    'radio' => [RadioComponent::class,          'radio',          ['qa'], ['qa', 'dev']],
    'toggle-buttons' => [ToggleButtonsComponent::class,  'toggle-buttons', ['qa'], ['qa', 'dev']],
    'text' => [TextInputComponent::class,      'text',           ['hello'], []],
    'email' => [EmailComponent::class,          'email',          ['x@y.com'], []],
    'phone' => [PhoneComponent::class,          'phone',          ['+1 555'], []],
    'currency' => [CurrencyComponent::class,       'currency',       ['42.50'], []],
    'color' => [ColorPickerComponent::class,    'color-picker',   ['#ff00aa'], []],
    'textarea' => [TextareaFormComponent::class,   'textarea',       ['multi line'], []],
    'markdown' => [MarkdownEditorComponent::class, 'markdown-editor', ['# title'], []],
    'rich' => [RichEditorComponent::class,     'rich-editor',    ['<p>hi</p>'], []],
]);

test('scalar component applies default from default[0]', function (string $componentClass, string $type, array $default, array $options): void {
    $field = makeFieldData($type, $default, $options);
    $component = (new $componentClass)->create($field);
    expect($component->getDefaultState())->toBe($default[0]);
})->with('scalar_components');

test('scalar component leaves default unset when default is null', function (string $componentClass, string $type, array $default, array $options): void {
    $field = makeFieldData($type, null, $options);
    $component = (new $componentClass)->create($field);
    // CurrencyComponent has a hardcoded ->default(0) baseline. All others should be null.
    if ($componentClass === CurrencyComponent::class) {
        expect($component->getDefaultState())->toBe(0);
    } else {
        expect($component->getDefaultState())->toBeNull();
    }
})->with('scalar_components');
