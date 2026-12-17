<div
    x-data="{
        previewUpdateTimer: null,
        pendingFormData: null,
        PREVIEW_DEBOUNCE_MS: 150,

        init() {
            Livewire.on('form-updated', (event) => {
                const formData = event[0]?.formData || event.formData || null;
                this.pendingFormData = formData;

                if (this.previewUpdateTimer) {
                    clearTimeout(this.previewUpdateTimer);
                }

                this.previewUpdateTimer = setTimeout(() => {
                    if (this.pendingFormData !== null) {
                        Livewire.dispatch('refresh-preview', { formData: this.pendingFormData });
                        this.pendingFormData = null;
                    }
                }, this.PREVIEW_DEBOUNCE_MS);
            });
        }
    }"
>
    @once
        {{-- Tippy (Filament tooltips) appends its root straight to <body> as an in-flow
             static block and only receives `position: absolute` from Popper on the next
             frame. For that frame the document grows by the tooltip's height and the
             browser's scroll anchoring compensates by scrolling the page, so hovering a
             field row drags the builder out from under the pointer. Taking the root out
             of flow at insertion keeps the document height stable; Popper still writes
             top/left inline once it has measured.

             This lives here rather than in the package stylesheet because that sheet is
             registered `loadedOnRequest()` and panel consumers compile their own Filament
             theme, so a rule there would never reach them. --}}
        <style>
            [data-tippy-root] {
                position: absolute;
                top: 0;
                left: 0;
            }
        </style>
    @endonce

    <div class="filaforms-builder">
        <!-- Desktop: Split layout -->
        <div class="grid grid-cols-2">
            <!-- Builder Panel -->
            <div class="py-0.5 pr-8">
                <div class="border-b text-xs uppercase font-semibold text-right pb-1 mb-4 pr-2 border-dashed">{{ __('filaforms::admin.headings.builder') }}</div>
                <div
                    x-sortable
                    @end.stop="$wire.updateSectionsOrder($event.target.sortable.toArray())"
                    class="flex flex-col gap-y-6"
                >
                    @foreach ($this->sections as $section)
                        @livewire('filaforms::manage-form-section', [
                            'form' => $this->formRecord,
                            'formSchema' => $this->formSchema,
                            'section' => $section
                        ], key('section-' . $section['id'] . '-v' . $this->schemaVersion))
                    @endforeach

                    @if(!count($this->sections))
                        <div class="fi-ta-empty-state px-6 py-16">
                            <div class="fi-ta-empty-state-content mx-auto grid max-w-md justify-items-center text-center">
                                <div class="fi-ta-empty-state-icon-ctn mb-6 rounded-full bg-primary-50 p-4 dark:bg-primary-950/50">
                                    <x-filament::icon
                                        icon="heroicon-o-squares-2x2"
                                        class="fi-ta-empty-state-icon h-8 w-8 text-primary-500 dark:text-primary-400"
                                    />
                                </div>

                                <h3 class="fi-ta-empty-state-heading text-lg font-semibold leading-7 text-gray-950 dark:text-white mb-2">
                                    {{ __('filaforms::admin.empty_states.no_sections_yet') }}
                                </h3>

                                <p class="fi-ta-empty-state-description text-sm text-gray-600 dark:text-gray-400 mb-6 leading-relaxed">
                                    {{ __('filaforms::admin.empty_states.no_sections_description') }}
                                </p>

                                <div class="fi-ta-empty-state-action">
                                    {{ $this->createSectionAction }}
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="flex justify-center">
                            {{ $this->createSectionAction }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Preview Panel -->
            <div class="border-l border-dashed pl-8 py-0.5">
                <div class="border-b text-xs uppercase font-semibold pb-1 mb-4 pl-2 border-dashed">{{ __('filaforms::admin.headings.preview') }}</div>
                @if($this->formRecord)
                    @livewire('filaforms::live-form-preview', [
                        'formRecord' => $this->formRecord
                    ], key('live-form-preview-' . $this->formRecord->id))
                @else
                    @livewire('filaforms::live-form-preview', [
                        'formSchema' => $this->formSchema
                    ], key('live-form-preview-standalone-v' . $this->schemaVersion))
                @endif
            </div>
        </div>
    </div>

    <x-filament-actions::modals />
</div>

