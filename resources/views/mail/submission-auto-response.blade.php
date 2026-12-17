<x-mail::message>
# {{ __('filaforms::public.emails.auto_response.heading') }}

@if($messageContent)
{!! $messageContent !!}
@else
{{ __('filaforms::public.emails.auto_response.thank_you', ['form_name' => $form->name]) }}

{{ __('filaforms::public.emails.auto_response.appreciate') }}
@endif

---

**{{ __('filaforms::public.emails.auto_response.form_label') }}** {{ $form->name }}
**{{ __('filaforms::public.emails.auto_response.submitted_label') }}** {{ $submission->created_at->translatedFormat(__('filaforms::public.date_format')) }}

{{ __('filaforms::public.emails.auto_response.thanks') }}<br>
{{ config('app.name') }}
</x-mail::message>