<x-mail::message>
# {{ __('filaforms::admin.emails.admin_notification.heading') }}

{{ __('filaforms::admin.emails.admin_notification.hello') }}

{{ __('filaforms::admin.emails.admin_notification.received', ['form_name' => $form->name]) }}

@if($form->description)
{{ $form->description }}
@endif

**{{ __('filaforms::admin.emails.admin_notification.submitted_label') }}** {{ $submission->created_at->translatedFormat(__('filaforms::public.date_format')) }}

@if($submission->user)
**{{ __('filaforms::admin.emails.admin_notification.submitted_by_label') }}** {{ $submission->user->name }} ({{ $submission->user->email }})
@else
**{{ __('filaforms::admin.emails.admin_notification.submitted_by_label') }}** {{ __('filaforms::admin.emails.admin_notification.guest_user') }}
@endif

@if($adminUrl)
<x-mail::button :url="$adminUrl">
{{ __('filaforms::admin.emails.admin_notification.view_button') }}
</x-mail::button>
@endif

{{ __('filaforms::admin.emails.admin_notification.thanks') }}<br>
{{ config('app.name') }}
</x-mail::message>