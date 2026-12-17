<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <title>{{ $form->name }} - {{ __('filaforms::public.messages.errors.unavailable') }}</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white font-sans antialiased">
    <div class="min-h-screen flex flex-col justify-center">
        <div class="flex-1 sm:mx-auto sm:w-full sm:max-w-md py-8 sm:py-16 md:py-24 lg:py-36">
            <div class="bg-white py-8 px-6 shadow-sm border border-gray-200 rounded-lg">
                <div class="text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    
                    <h1 class="mt-4 text-xl font-semibold text-gray-900">{{ $form->name }}</h1>
                    <p class="mt-2 text-sm text-gray-600">{{ $message }}</p>
                    
                    <div class="mt-6">
                        <a href="{{ url('/') }}" class="text-primary-600 hover:text-primary-500">
                            {{ __('filaforms::public.buttons.back_to_home') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>