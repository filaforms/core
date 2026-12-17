<div class="min-h-screen bg-gray-50 dark:bg-gray-950">
    {{-- Header --}}
    <div class="sticky top-0 z-10 bg-white px-6 py-3 dark:bg-gray-900">
        <div class="flex w-full items-center justify-between">
            <nav class="flex items-center gap-2.5 text-sm">
                <a
                    href="{{ $backUrl }}"
                    class="flex items-center gap-2 font-medium text-gray-600 transition hover:text-gray-950 dark:text-gray-400 dark:hover:text-white"
                >
                    <x-filament::icon
                        icon="heroicon-o-rectangle-group"
                        class="h-5 w-5"
                    />
                    {{ __('filaforms::admin.templates.navigation_label') }}
                </a>
                <x-filament::icon
                    icon="heroicon-m-chevron-right"
                    class="h-4 w-4 text-gray-400 dark:text-gray-500"
                />
                <span class="font-medium text-gray-700 dark:text-gray-300">
                    {{ $templateData['name'] ?? '' }}
                </span>
            </nav>

            <x-filament::button
                wire:click="useTemplate"
                size="xs"
            >
                {{ __('filaforms::admin.templates.use_template') }}
            </x-filament::button>
        </div>
    </div>

    {{-- Centered form preview --}}
    <div class="flex justify-center px-6 pb-32 pt-32">
        <div class="w-full max-w-2xl">
            <div class="mb-6">
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">
                    {{ $templateData['name'] ?? '' }}
                </h1>

                @if($templateData['description'] ?? null)
                    <p class="mt-2 text-lg text-gray-600 dark:text-gray-400">
                        {{ $templateData['description'] }}
                    </p>
                @endif
            </div>

            <livewire:filaforms::live-form-preview
                :form-schema="$previewSchema"
                :key="'preview-' . $templateKey"
            />
        </div>
    </div>
</div>
