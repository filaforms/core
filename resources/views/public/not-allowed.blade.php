<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <title>{{ $form->name }} - {{ __('filaforms::public.messages.errors.access_restricted') }}</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white font-sans antialiased">
    <div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bg-white py-8 px-6 shadow-sm border border-gray-200 rounded-lg">
                <div class="text-center">
                    <svg class="mx-auto h-12 w-12 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                    
                    <h1 class="mt-4 text-xl font-semibold text-gray-900">{{ $form->name }}</h1>
                    <p class="mt-2 text-sm text-gray-600">{{ $message }}</p>
                    
                    <div class="mt-6 space-y-2">
                        @auth
                            <a href="{{ url('/') }}" class="block text-primary-600 hover:text-primary-500">
                                {{ __('filaforms::public.buttons.back_to_home') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="block text-primary-600 hover:text-primary-500">
                                {{ __('filaforms::public.buttons.sign_in') }}
                            </a>
                            <a href="{{ url('/') }}" class="block text-gray-500 hover:text-gray-400">
                                {{ __('filaforms::public.buttons.back_to_home') }}
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>