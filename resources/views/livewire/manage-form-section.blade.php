<div class="enhanced-form-section bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden"
     x-sortable-item="{{ $section['code'] }}"
     id="{{ $section['code'] }}"
     x-data="{
        expanded: true,
        isHovered: false
     }"
     @mouseenter="isHovered = true"
     @mouseleave="isHovered = false">

    <!-- Section Header -->
    <div class="px-4 py-2.5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3 flex-1 min-w-0">
                <!-- Drag Handle -->
                <div x-sortable-handle
                     class="opacity-0 group-hover:opacity-100 cursor-grab hover:cursor-grabbing text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-opacity"
                     :class="{ 'opacity-100': isHovered }">
                    <x-filament::icon icon="heroicon-m-bars-3" class="w-4 h-4"/>
                </div>

                <!-- Section Info -->
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-medium text-gray-950 dark:text-white truncate">
                            {{ $section['name'] }}
                        </h3>

                        @if(!($this->sectionData?->active ?? true))
                            <x-filament::badge color="warning" size="xs">
                                {{ __('filaforms::admin.labels.hidden') }}
                            </x-filament::badge>
                        @endif
                    </div>

                    @if($this->sectionData?->description)
                        <div class="flex items-center mt-1">
                            <span class="text-xs text-gray-400 dark:text-gray-500 truncate max-w-48">{{ $this->sectionData->description }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Controls -->
            <div class="flex items-center gap-1">
                <x-filament::icon-button
                        icon="heroicon-m-chevron-down"
                        size="sm"
                        color="gray"
                        class="transition-transform"
                        ::class="{ 'rotate-180': !expanded }"
                        @click="expanded = !expanded"
                        tooltip="{{ __('filaforms::admin.tooltips.toggle_section') }}"
                />

                <div class="opacity-0 group-hover:opacity-100 transition-opacity" :class="{ 'opacity-100': isHovered }">
                    {{ $this->actions() }}
                </div>
            </div>
        </div>
    </div>

    <!-- Section Content -->
    <div x-show="expanded"
         x-transition:enter="transition-all ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition-all ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-1"
         class="border-t border-gray-200 dark:border-gray-700"
    >
        <!-- Field Grid -->
        <div class="p-4">
            <div
                    x-sortable
                    x-sortable-group="fields"
                    data-section-id="{{ $section['id'] }}"
                    class="field-grid space-y-2"
                    @end.stop="
                    const sectionId = '{{ $section['id'] }}';
                    const fromSectionId = $event.from.dataset.sectionId;
                    const toSectionId = $event.to.dataset.sectionId;

                    if (fromSectionId !== toSectionId) {
                        const fieldId = $event.item.dataset.fieldId;
                        $wire.call('moveFieldToSection', fieldId, fromSectionId, toSectionId, $event.newIndex);
                    } else {
                        const fieldCodes = Array.from($event.to.children).map(child => child.dataset.fieldCode);
                        $wire.updateFieldsOrder(sectionId, fieldCodes);
                    }
                "
                    x-data="{
                        dropZoneActive: false,
                        dragCounter: 0
                    }"
                    @dragenter.prevent="dragCounter++; dropZoneActive = true"
                    @dragleave.prevent="dragCounter--; if(dragCounter === 0) dropZoneActive = false"
                    @drop.prevent="dragCounter = 0; dropZoneActive = false"
                    @dragover.prevent
                    :class="{
                        'fi-fo-field-grid--drop-active': dropZoneActive,
                        'min-h-[120px] border border-dashed rounded-lg transition-all duration-200 relative': !{{ count($this->fields) }},
                        'border-gray-200 dark:border-gray-700': !{{ count($this->fields) }} && !dropZoneActive,
                        'border-primary-400 dark:border-primary-500 bg-primary-50/50 dark:bg-primary-950/10': !{{ count($this->fields) }} && dropZoneActive
                    }"
            >
                {{-- Use Blade component instead of Livewire component for each field --}}
                @foreach ($this->fields as $field)
                    <x-filaforms::form-field-item
                        :field="$field"
                        :section="$section"
                        :section-id="$section['id']"
                        :show-width-control="$this->showWidthControl()"
                        wire:key="field-{{ $field['id'] }}"
                    />
                @endforeach

                <!-- Empty State -->
                @if(!count($this->fields))
                    <div class="empty-state absolute inset-0 flex items-center justify-center pointer-events-none select-none">
                        <p class="text-xs text-gray-400 dark:text-gray-600">{{ __('filaforms::admin.placeholders.drop_fields_here') }}</p>
                    </div>
                @endif
            </div>

            <!-- Action Buttons -->
            <div class="mt-3 {{ count($this->fields) ? 'pt-3 border-t border-gray-100 dark:border-gray-800' : '' }}">
                {{ $this->createFieldAction() }}
            </div>
        </div>
    </div>

    <x-filament-actions::modals/>
</div>
