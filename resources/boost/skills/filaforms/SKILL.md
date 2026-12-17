---
name: filaforms
description: Use when working with FilaForms in a Laravel and Filament application - registering the plugin, reacting to form submissions, querying submissions, or configuring field types and post-submit actions.
---

# FilaForms

FilaForms is a self-hosted form builder shipped as a Filament plugin. Forms are
created visually in the Filament panel, and their submissions are stored in this
application's own database.

## The rule that prevents most mistakes

Do not write code to define a form. There is no form-builder DSL to call. A user
builds the form in the panel; your code reacts to what it collects.

## Install

```php
use FilaForms\Core\FilaFormsPlugin;

public function panel(Panel $panel): Panel
{
    return $panel->plugin(FilaFormsPlugin::make());
}
```

Run `php artisan migrate` afterwards. The package ships its own migrations.

## React to a submission

```php
use FilaForms\Core\Events\FormSubmitted;

final class NotifySales
{
    public function handle(FormSubmitted $event): void
    {
        if ($event->form->slug !== 'demo-request') {
            return;
        }

        Mail::to('sales@example.com')->send(
            new DemoRequested($event->submission->data)
        );
    }
}
```

`FormSubmitted` carries `$form` and `$submission` only. Submitted values are on
`$submission->data` (cast to array). Uploaded files are already stored on the
configured filesystem disk, so `data` holds paths, not upload objects.

## Query submissions

```php
use FilaForms\Core\Models\FormSubmission;

$recent = FormSubmission::query()
    ->whereRelation('form', 'slug', 'contact')
    ->with('form')
    ->latest()
    ->limit(20)
    ->get();
```

Relationships: `Form::submissions()`, `Form::events()`,
`FormSubmission::form()`, `FormSubmission::user()`. `FormSubmission::isAnonymous()`
tells you whether a submission had an authenticated user. Models use ULID keys.

## Configure

All configuration is fluent on the plugin instance:

```php
FilaFormsPlugin::make()
    ->onlyFieldTypes(['text', 'email', 'textarea'])
    ->defaultPostSubmitAction('message')
    ->configureSubmissionsTable(fn ($table) => $table->defaultSort('created_at', 'desc'));
```

Available: `formUrlUsing`, `dateFormatUsing`, `dateTimeFormatUsing`,
`registerFieldTypes`, `onlyFieldTypes`, `defaultPostSubmitAction`,
`registerPostSubmitAction`, `configureFormsTable`, `configureSubmissionsTable`.

## Link to a public form

```php
$url = FilaFormsPlugin::make()->getFormUrl($form);
```

Public forms resolve through the packaged `filaforms.public.show` route using the
form's ULID. Do not construct that URL manually.
