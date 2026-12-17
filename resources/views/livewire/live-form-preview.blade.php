<form wire:submit.prevent="" class="space-y-6" >
    {{ $this->form }}

    <!-- Submit button matching public form style -->
    @if($formRecord && $formRecord->settings->experience->isSimpleMode())
        <x-filament::button type="button" disabled size="lg" class="w-full sm:w-auto opacity-60">
            {{ $formRecord->settings->experience->getSubmitButtonText() ?? __('filaforms::public.buttons.submit') }}
        </x-filament::button>
    @elseif(!$formRecord)
        {{-- Standalone mode submit button --}}
        <x-filament::button type="button" disabled size="lg" class="w-full sm:w-auto opacity-60">
            {{ __('filaforms::public.buttons.submit') }}
        </x-filament::button>
    @endif
</form>

@push('scripts')
    <script>
        document.addEventListener('livewire:initialized', () => {
            // Listen for preview toggle events
            Livewire.on('preview-toggled', (showPreview) => {
                // Optional: Add smooth scroll to preview when opened
                if (showPreview) {
                    setTimeout(() => {
                        const previewElement = document.querySelector('.filaforms-plugin-preview');
                        if (previewElement) {
                            previewElement.scrollIntoView({behavior: 'smooth', block: 'start'});
                        }
                    }, 100);
                }
            });
        });
    </script>
@endpush