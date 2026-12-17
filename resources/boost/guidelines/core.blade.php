# FilaForms

FilaForms is a self-hosted form builder that installs as a Filament plugin. Forms
are built visually in the panel and stored in the host application's database.
Never hand-write a Filament schema to "create a FilaForms form": the builder owns
that. Your code reacts to submissions.

## Registering the plugin

```php
use FilaForms\Core\FilaFormsPlugin;

public function panel(Panel $panel): Panel
{
    return $panel->plugin(FilaFormsPlugin::make());
}
```

## Reacting to a submission

Every submission dispatches `FilaForms\Core\Events\FormSubmitted` with two
readonly properties: `$form` (`FilaForms\Core\Models\Form`) and `$submission`
(`FilaForms\Core\Models\FormSubmission`). Submitted values live on
`$submission->data`, which is cast to an array.

```php
use FilaForms\Core\Events\FormSubmitted;

final class CreateLeadFromSubmission
{
    public function handle(FormSubmitted $event): void
    {
        if ($event->form->slug !== 'contact') {
            return;
        }

        Lead::query()->create([
            'email' => $event->submission->data['email'],
            'submission_id' => $event->submission->getKey(),
        ]);
    }
}
```

## Querying submissions

`Form` has `submissions()` (HasMany) and `events()` (HasMany). `FormSubmission`
has `form()` and `user()` (BelongsTo) plus `isAnonymous()`. Both models use ULID
primary keys.

```php
use FilaForms\Core\Models\FormSubmission;

FormSubmission::query()
    ->whereRelation('form', 'slug', 'contact')
    ->latest()
    ->get();
```

## Configuring the plugin

`FilaFormsPlugin` is fluent. The methods that exist:
`formUrlUsing()`, `dateFormatUsing()`, `dateTimeFormatUsing()`,
`registerFieldTypes()`, `onlyFieldTypes()`, `defaultPostSubmitAction()`,
`registerPostSubmitAction()`, `configureFormsTable()`, `configureSubmissionsTable()`.
Do not invent others.

## Public form URLs

Public forms render at the packaged route `filaforms.public.show`, keyed by the
form's ULID. Use `FilaFormsPlugin::getFormUrl($form)` rather than building the
URL by hand.
