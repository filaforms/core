<div class="filaforms" x-data="{
    showSuccess: false,
    redirectUrl: null,
    hasStartedTracking: false,
    allowMultiple: {{ $this->allowsMultipleSubmissions() ? 'true' : 'false' }},
    trackStart() {
        if (!this.hasStartedTracking) {
            this.hasStartedTracking = true;
            $wire.trackStart();
        }
    },
    resetForm() {
        this.showSuccess = false;
        this.redirectUrl = null;
        this.hasStartedTracking = false;
        $wire.resetForm();
    }
}" @form-submitted.window="
    redirectUrl = $event.detail[0].redirect || null;

    if ($event.detail[0].success && redirectUrl) {
        window.location.href = redirectUrl;
        return;
    }

    showSuccess = $event.detail[0].success;

    if (showSuccess) {
        setTimeout(() => {
            const successEl = document.getElementById('form-success-message');
            if (successEl) successEl.focus();
        }, 100);
    }
">
    @foreach($this->postSubmissionScripts as $script)
        <script src="{{ $script }}" async></script>
    @endforeach

    <!-- Post-Submission Component State -->
    @if($this->pendingPaymentSubmissionId && $this->postSubmissionComponent)
        <div class="space-y-6">
            <livewire:dynamic-component
                :component="$this->postSubmissionComponent"
                :submissionId="$this->pendingPaymentSubmissionId" />
        </div>
    @endif

    @if(! $this->pendingPaymentSubmissionId || ! $this->postSubmissionComponent)
        <!-- Success State Component -->
        <div x-show="showSuccess" x-cloak @reset-form.window="resetForm()">
            <x-filaforms::public.success-state
                :message="$this->getSuccessMessage()"
                :formName="$this->getFormName()"
                :formDescription="$this->getFormDescription()"
                :allowMultiple="$this->allowsMultipleSubmissions()"
                :submittedAt="now()->translatedFormat(__('filaforms::public.date_format'))"
            />
        </div>

        <!-- Form (Hidden when success is shown) -->
        <div x-show="!showSuccess">

            <!-- Form Header -->
            @if($this->getFormName())
                <div class="mb-6">
                    <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">
                        {{ $this->getFormName() }}
                    </h1>

                    @if($this->getFormDescription())
                        <p class="mt-2 text-lg text-gray-600 dark:text-gray-400">
                            {{ $this->getFormDescription() }}
                        </p>
                    @endif
                </div>
            @endif

            <!-- Form Fields -->
            <form wire:submit="submit"
                  class="space-y-6"
                  @click="trackStart()"
                  @focus.capture="trackStart()"
                  @input.capture="trackStart()">
                {{ $this->form }}

                <!-- Submit button only for simple mode (wizard mode has built-in submit button) -->
                @if($this->isSimpleMode())
                    <x-filament::button type="submit" wire:target="submit" size="lg" class="w-full sm:w-auto">
                        {{ $this->getSubmitButtonText() }}
                    </x-filament::button>
                @endif
            </form>
        </div>
    @endif
</div>
