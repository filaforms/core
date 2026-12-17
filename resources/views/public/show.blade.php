@php use Filament\Support\Facades\FilamentAsset; @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $form->name }}</title>

    <link rel="shortcut icon" href="/favicon.ico"/>

    {{-- Filament color variables and fonts --}}
    @filamentStyles
    @livewireStyles

    {{-- FilaForms compiled CSS (includes Filament + Tailwind) --}}
    <link rel="stylesheet" href="{{ FilamentAsset::getStyleHref('filaforms-plugin', package: 'filaforms/core') }}"/>

    <style>
        [x-cloak] { display: none !important; }
    </style>

    @if(app()->environment('testing'))
        <style>
            .bg-gray-50 { background-color: #f9fafb; }
            .text-gray-500 { color: #6b7280; }
            .text-gray-700 { color: #374151; }
        </style>
    @endif

    @if($form->settings->experience->customCss ?? false)
        <style>{!! $form->settings->experience->customCss !!}</style>
    @endif
</head>
<body class="filaforms bg-gray-50 font-sans antialiased">
<div class="min-h-screen flex flex-col">
    <div class="flex-1 py-12 md:py-16 lg:py-20">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <livewire:filaforms::form-renderer :form-record="$form"/>
        </div>
    </div>
</div>

@livewire('notifications')

@filamentScripts
@livewireScripts

<script>
    {!! $form->settings->experience->customJs ?? '' !!}
</script>
</body>
</html>