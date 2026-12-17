# Changelog

All notable changes to `filaforms/core` will be documented in this file.

## 3.5.3 - 2026-08-30

<!-- Release notes generated using configuration in .github/release.yml at 3.x -->
### What's Changed

#### Other Changes

* feat: expand the template library to 110 and let templates carry form settings by @ManukMinasyan in https://github.com/filaforms/core/pull/81

**Full Changelog**: https://github.com/filaforms/core/compare/3.5.2...3.5.3

## 3.5.1 - 2026-08-28

<!-- Release notes generated using configuration in .github/release.yml at 3.x -->
### What's Changed

#### Other Changes

* fix: support uuid and ulid keyed user models by @ManukMinasyan in https://github.com/filaforms/core/pull/78

**Full Changelog**: https://github.com/filaforms/core/compare/3.5.0...3.5.1

## Unreleased

**Added**

- Laravel Boost guidelines (`resources/boost/guidelines/core.blade.php`) and an agent skill (`resources/boost/skills/filaforms/SKILL.md`) now ship with the package. Boost discovers both in installed packages, so `php artisan boost:install` adds FilaForms guidance to the host application's AI guideline files without any configuration. (#82)
- The bundled template library grows from 33 templates in 8 categories to 110 in 13. The new categories are Education, Healthcare, Real Estate, Legal, and Agency & Freelance, and every category now holds at least eight templates so no filter in the template gallery returns a near-empty grid. The new templates were chosen to exercise the whole field library: all 24 registered field types now appear in at least one template, where previously 12 never appeared in any. A test asserts that property, so a newly registered field type fails the suite until a template demonstrates it.
- Templates can now carry form-level configuration, not just fields. A template may declare an `experience` object (success message, post-submit action, wizard mode, button labels) and a `notification_config` object (admin recipients, subject template, auto-response), which `createFormFromTemplate()` applies to the created form. `notification_config.auto_response_email_field` names a template field code and is rewritten to the code generated when the form is saved, so the auto-response is wired up without the user opening the notification settings. Values passed in `$extraFormData` still win over template values. Nine templates ship configured this way, including Contact Form, Job Application, Support Ticket, and Legal Client Intake.
- Template fields gained `description`, `default`, and a full `validation` list. Previously `applyTemplate()` mapped only the `required` shorthand and dropped everything else, so a template could not ship a helper text, a pre-checked toggle, or a `min:20` rule. The `required` shorthand still works and is de-duplicated against an explicit `required` entry in `validation`.

**Fix**

- Support applications whose user model is keyed by UUID or ULID instead of an auto-incrementing integer. The `forms.user_id` and `form_submissions.user_id` columns are now typed from the key type of the model in `auth.providers.users.model`, so the migration no longer creates an `UNSIGNED BIGINT` foreign key against a `CHAR(36)` primary key. `ProcessFormSubmissionAction::execute()` accepts `int|string|null` for the user id, which previously threw a `TypeError` on every authenticated submission in a UUID-keyed application, and `Utils::getCurrentTenantId()` was widened the same way. Existing installations are unaffected: their migration has already run, and an integer-keyed user model still produces the same `UNSIGNED BIGINT` column. Widening the signature is backward compatible for callers; it only breaks a subclass that overrides `ProcessFormSubmissionAction::execute()` with the narrower `?int` parameter. (#78)
- Multi-tenant applications with a UUID- or ULID-keyed tenant model can now type the tenant foreign key by naming the model in the new `filaforms.database.tenant_model` config key. It defaults to `null`, which keeps the current `UNSIGNED BIGINT` column. Applications that published `config/filaforms.php` before this release must add the key to their published copy to use it. (#78)

## 3.5.0 - 2026-08-10

**Added**

- Submissions can now be filtered by the values of a form's choice fields — select, radio, toggle buttons, multi-select and checkbox list — alongside the existing date-range and user filters. Filters are built from each field's own options, and because the export action runs off the table query, exports follow the active filters. Custom field types can supply their own filter through the field type's `tableFilter()` definition, which was previously declared but never used. (#75)

**Fix**

- Moving the mouse across the form builder no longer scrolls the page out from under the pointer. Two layout mutations on hover were responsible: Tippy (which powers Filament tooltips) appends its root to `<body>` as an in-flow static block and only receives `position: absolute` from Popper on the next frame, so for that frame the document grows and scroll anchoring compensates; and the width control was revealed with `x-show`, reflowing the row and squeezing the label the pointer was heading for. The tooltip root is now pinned out of flow at insertion, and the width control sits outside the flow next to the action buttons. (#77)
- Carries the field-option repeater fix released in 3.4.2 (see below).

## 3.4.2 - 2026-08-10

**Fix**

- Editing the options of a choice field no longer breaks the field editor. Typing in the last option auto-appends a blank row; that row was keyed by an integer instead of a UUID, and Filament's repeater reorder rebuilds its state with `[...array_flip($newKeyOrder), ...$rawState]`, where PHP renumbers integer keys and leaks the flipped position indices into the state as bare integers. After dragging an option, every further keystroke in the option list threw `TypeError: Argument #1 ($option) must be of type array, int given`.

## 3.4.0 - 2026-07-18

**Added**

- Complete English localization of the remaining hardcoded admin and public strings on the 3.x (Filament v5) line. Enum labels (visibility operator/mode/logic, validation rules, field-type capabilities, form events), field-type and schema copy, public validation and expandable-text strings, and user-facing timestamps (via `translatedFormat`) are now wrapped in `__('filaforms::...')` with keys shipped in `resources/lang/en`, so apps can fully translate the package by publishing `filaforms::` overrides. No behavior change for English. (#69)

**Fix**

- Rebuilt the shipped `resources/dist` assets so the `opacity-60` styling on disabled preview buttons — a Blade-only change on the 3.x line that never rebuilt the bundle — actually ships. (#72)

**Chore**

- Dependency refresh: `composer.json` now resolves testbench ^11 (Laravel 13 + Symfony 8) and Filament moves to 5.7.1. Includes behavior-preserving refactors from the updated rector/pest toolchain and hardens three previously false-passing notification tests that Filament 5.7's stricter `assertNotified()` exposed. (#72)
- CI: bump `actions/checkout` 6→7 (#70) and `actions/cache` 5→6 (#71).

## 3.3.0 - 2026-05-25

**Added**

- `SectionForm::extendSchemaUsing()` — register additional fields for the section create/edit modals from a service provider. Values bound to `settings.*` persist into the section's `settings` JSON with no further wiring.

**Fix**

- The section edit modal now round-trips the section's `settings`, and `updateSection()` deep-merges `settings` so a partial update no longer drops unrelated keys.

## 3.2.0 - 2026-05-11

**Fix**

- Persist visibility-condition values on the very first **Add Field** save. Previously, picking a comparison value (e.g. selecting `Designer` for an `equals` condition) showed the selection in the UI but Livewire's entangle to the row's value path silently failed because the default condition row only carried `field_code` + `operator`. Default rows are now seeded with all value keys (`value`, `single_value`, `multiple_values`, `boolean_value`, `text_value`) so every visible input can two-way-bind reliably. Subsequent edits already worked; this aligns first-create with edit. (#66)
- Mark the visibility-condition Value input as required when the chosen operator demands one (`equals`, `not_equals`, `contains`, `not_contains`, `greater_than`, `less_than`). `is_empty` / `is_not_empty` skip the requirement. Prevents saving a row with `value: null` that silently matches nothing at runtime. (#66)
- Warn the admin when deleting a field that is referenced by another field's visibility condition. The delete-confirmation modal now lists the dependent field labels. (#66)

**Behavior change**

- A visibility condition whose target field has been deleted now treats the dependent field as **hidden** on the public form, matching the builder preview and the PHP evaluator. Previously the Alpine generator filtered the dangling condition out, which left the dependent field unconditionally visible — a data-leak risk if the admin assumed the preview was authoritative. Forms with previously-deleted condition targets will see those dependent fields disappear on the public URL after upgrading; intentionally-orphaned conditions need their visibility mode switched back to `always_visible`. (#66)

**UX**

- Field edit modal: merged the standalone **Default Value** tab into the General tab, placed directly above the Options repeater. Matches how every other zero-code form builder organises this. State model is unchanged. (#66)
- Field type selector: when `FIELD_TYPE_LOCK` is enabled and editing an existing field, the disabled selector now shows an information-icon hint tooltip explaining why the type can't be changed (instead of always-visible helper text). (#66)

**Upgrading**

- A small number of installs upgraded from an older 3.x release still carry a legacy `forms.is_public` column (NOT NULL, no default) that the package no longer writes. New `INSERT`s fail with a NOT NULL constraint violation. Drop the column in your application with a one-off migration:
  ```php
  Schema::table('forms', function (Blueprint $table): void {
      if (Schema::hasColumn('forms', 'is_public')) {
          foreach (['forms_tenant_public_active_idx', 'forms_public_active_idx'] as $idx) {
              try { $table->dropIndex($idx); } catch (\Throwable) {}
          }
          $table->dropColumn('is_public');
      }
  });
  
  
  ```
  Fresh installs and installs that always used the package's auto-loaded migration are unaffected.

## 3.1.3 - 2026-05-10

**Chore**

- Allow `spatie/laravel-sluggable ^4.0` alongside `^3.8` so apps can adopt v4. No code changes — v4's `HasSlug` API used by `Form` is fully backward compatible.

## 3.1.2 - 2026-05-10

**Fix**

- Prevent `TypeError` 500 when clicking **Add Option** on a Select, Radio, Multi-Select, Checkbox List, or Toggle Buttons field in the form builder. The Default Value tab's Select previously received a null label from a freshly added (still-empty) option row, crashing the field editor modal. Empty option rows are now filtered before being passed to the default-value Select. (#65)

## v2.0.0 - 2026-04-22

<!-- Release notes generated using configuration in .github/release.yml at 2.x -->
### What's Changed

#### Other Changes

* refactor: rename formJson to formSchema in FormRenderer by @ManukMinasyan in https://github.com/filaforms/core/pull/21
* feat: plugin extensibility API, UI improvements, and new features (2.x backport) by @ManukMinasyan in https://github.com/filaforms/core/pull/23
* fix: scope plugin CSS to prevent leaking into host site styles (#5129) by @ManukMinasyan in https://github.com/filaforms/core/pull/25
* feat: phone placeholder, validation message, and browser autofill [2.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/26
* feat: store original filenames in file uploads [2.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/29
* ci: add auto-release workflow and normalize CI naming by @ManukMinasyan in https://github.com/filaforms/core/pull/31
* feat: submission detail page with metadata capture by @ManukMinasyan in https://github.com/filaforms/core/pull/33
* fix: remove dead redirect countdown code by @ManukMinasyan in https://github.com/filaforms/core/pull/36
* fix: add clickable globe icon and helper text to URL fields [2.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/38
* fix: hardcoded route in email notification and missing conditional visibility flag by @ManukMinasyan in https://github.com/filaforms/core/pull/40
* feat: support wizard display mode in standalone forms [2.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/41
* fix: remove authorize call in ViewFormSubmission [2.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/44
* fix: auto-generate slug from name using spatie/laravel-sluggable [2.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/49

**Full Changelog**: https://github.com/filaforms/core/compare/1.0.1...v2.0.0

## 3.0.0 - 2026-04-22

<!-- Release notes generated using configuration in .github/release.yml at 3.x -->
### What's Changed

#### Other Changes

* refactor: rename formJson to formSchema in FormRenderer by @ManukMinasyan in https://github.com/filaforms/core/pull/20
* Feat/post submit action merge tags by @ManukMinasyan in https://github.com/filaforms/core/pull/22
* Bug fixes and improvements for 3.x by @ManukMinasyan in https://github.com/filaforms/core/pull/24
* feat: phone placeholder, validation message, and browser autofill [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/27
* feat: store original filenames in file uploads [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/28
* ci: add auto-release workflow and normalize CI naming by @ManukMinasyan in https://github.com/filaforms/core/pull/30
* fix: remove dead redirect countdown code by @ManukMinasyan in https://github.com/filaforms/core/pull/35
* feat: submission detail page with metadata capture [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/34
* fix: add clickable globe icon and helper text to URL fields [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/39
* feat: support wizard display mode in standalone forms [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/32
* fix: remove authorize call in ViewFormSubmission [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/43
* fix: prevent expandable text panel from closing during text selection [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/46
* fix: add opacity-60 to disabled preview submit buttons [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/45
* fix: auto-generate slug from name using spatie/laravel-sluggable [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/48
* test: add browser testing and Testing Trophy architecture [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/50
* feat: add Laravel 13 support [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/56
* feat: remove is_public column and PUBLIC_FORMS feature flag [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/58
* chore(deps): bump dependabot/fetch-metadata from 2.5.0 to 3.0.0 by @dependabot[bot] in https://github.com/filaforms/core/pull/57
* chore(deps): bump actions/setup-node from 4 to 6 by @dependabot[bot] in https://github.com/filaforms/core/pull/51
* fix: strip HTML tags from submission display and email merge tags [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/54
* fix: phone field empty submission not showing validation errors [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/55
* fix: add reply-to from submitter email in admin notifications [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/53
* fix: use pathinfo() instead of guessExtension() for file uploads [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/52
* feat: add form prefilling and field type lock toggle [3.x] by @ManukMinasyan in https://github.com/filaforms/core/pull/47

### New Contributors

* @dependabot[bot] made their first contribution in https://github.com/filaforms/core/pull/57

**Full Changelog**: https://github.com/filaforms/core/compare/1.0.1...3.0.0
