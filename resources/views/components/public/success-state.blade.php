@props([
    'message' => null,
    'formName' => null,
    'formDescription' => null,
    'allowMultiple' => false,
    'submittedAt' => null,
])

<div id="form-success-message" class="min-h-[400px] flex flex-col items-center justify-center p-4">

    <div class="w-full max-w-xl mx-auto">
        <!-- Success Container -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">

            <!-- Success Header with Icon -->
            <div class="bg-gradient-to-br from-green-50 to-emerald-50 dark:from-green-950/20 dark:to-emerald-950/20 px-6 py-8 text-center">
                <!-- Success Icon -->
                <div class="inline-flex items-center justify-center w-20 h-20 bg-white dark:bg-gray-800 rounded-full shadow-sm mb-4">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-green-500 to-emerald-600 rounded-full">
                        @svg('heroicon-o-check', 'h-9 w-9 text-white')
                    </div>
                </div>

                <!-- Subtitle -->
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ $formName ?: __('filaforms::public.messages.success.title') }}
                </p>
            </div>

            <!-- Content Area -->
            <div class="p-6 space-y-6">
                <!-- Success Message -->
                @if($message)
                    <div class="prose prose-sm prose-gray dark:prose-invert max-w-none text-center">
                        {!! $message !!}
                    </div>
                @endif

                <!-- Submission Timestamp -->
                @if($submittedAt)
                    <div class="text-center">
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ __('filaforms::public.messages.success.submitted_at', ['time' => $submittedAt]) }}
                        </p>
                    </div>
                @endif

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-3 justify-center pt-2">
                    <!-- Submit Another Response button when multiple submissions allowed -->
                    <button x-show="allowMultiple"
                            x-cloak
                            type="button"
                            @click="resetForm()"
                            class="inline-flex items-center justify-center px-6 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 border border-gray-300 dark:border-gray-600 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800">
                        @svg('heroicon-o-arrow-path', 'w-4 h-4 mr-2')
                        {{ __('filaforms::public.buttons.submit_another') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>