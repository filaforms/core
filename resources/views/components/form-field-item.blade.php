@props([
    'field',
    'section',
    'sectionId',
    'showWidthControl' => true,
])

@php
    use FilaForms\Core\Services\FieldTypeManager;
    use FilaForms\Core\Enums\FormFieldWidth;

    $fieldTypeManager = app(FieldTypeManager::class);
    $fieldTypeData = $fieldTypeManager->get($field['type']);

    $displayName = $fieldTypeData?->label ?? ucfirst(str_replace(['-', '_'], ' ', $field['type']));
    $icon = $fieldTypeData?->icon ?? 'heroicon-o-squares-plus';

    // Smart Filament color categorization based on field functionality
    $color = match($field['type']) {
        'text', 'textarea', 'email', 'number', 'currency' => 'primary',
        'phone', 'link', 'rich-editor', 'markdown-editor', 'tags-input', 'color-picker' => 'info',
        'select', 'multi-select', 'radio', 'checkbox', 'checkbox-list', 'toggle' => 'success',
        'date', 'date-time', 'file-upload' => 'warning',
        default => 'gray'
    };

    $isRequired = $field['required'] ?? false;
    $isActive = $field['active'] ?? true;
    $fieldWidth = $field['width'] ?? '100';
@endphp

<div id="{{ $field['id'] }}"
     data-field-id="{{ $field['id'] }}"
     data-field-code="{{ $field['code'] }}"
     class="group bg-white dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700 px-3 py-2 transition-all duration-200 hover:border-gray-300 dark:hover:border-gray-600 hover:shadow-sm"
     x-sortable-item="{{ $field['code'] }}"
     x-data="{
        editing: false,
        saving: false,
        fieldLabel: @js($field['label']),
        originalLabel: @js($field['label']),
        fieldRequired: @js($isRequired),
        originalRequired: @js($isRequired),
        fieldWidth: @js($fieldWidth),
        originalWidth: @js($fieldWidth),
        isHovered: false,
        fieldId: @js($field['id']),
        sectionId: @js($sectionId),

        get isValid() {
            const trimmed = this.fieldLabel.trim();
            return trimmed.length > 0 && trimmed.length <= 255;
        },

        get hasChanges() {
            return this.fieldLabel !== this.originalLabel ||
                   this.fieldRequired !== this.originalRequired;
        },

        async saveField() {
            const trimmed = this.fieldLabel.trim();
            if (!trimmed) {
                alert(@js(__('filaforms::admin.validation.field_label_required')));
                return;
            }
            if (trimmed.length > 255) {
                alert(@js(__('filaforms::admin.validation.field_label_max_length')));
                return;
            }

            this.saving = true;
            try {
                await $wire.updateFieldInline(this.sectionId, this.fieldId, trimmed, this.fieldRequired);
                this.editing = false;
                this.originalLabel = this.fieldLabel;
                this.originalRequired = this.fieldRequired;
            } catch (error) {
                this.fieldLabel = this.originalLabel;
                this.fieldRequired = this.originalRequired;
                console.error('Save failed:', error);
            } finally {
                this.saving = false;
            }
        },

        startEditing() {
            this.editing = true;
            this.$nextTick(() => {
                this.$refs.labelInput?.focus();
                this.$refs.labelInput?.setSelectionRange(this.fieldLabel.length, this.fieldLabel.length);
            });
        },

        startEditingSelectAll() {
            this.editing = true;
            this.$nextTick(() => {
                this.$refs.labelInput?.focus();
                this.$refs.labelInput?.select();
            });
        },

        cancelEditing() {
            this.fieldLabel = this.originalLabel;
            this.fieldRequired = this.originalRequired;
            this.editing = false;
        },

        setWidth(width) {
            if (this.fieldWidth === width.toString()) return;

            this.fieldWidth = width.toString();
            this.originalWidth = this.fieldWidth;

            // Debounced server sync - queue the update
            window.filaformsWidthQueue = window.filaformsWidthQueue || {};
            window.filaformsWidthQueue[this.fieldId] = {
                sectionId: this.sectionId,
                fieldId: this.fieldId,
                width: width,
                wire: $wire
            };

            // Debounce: only send after 500ms of no changes
            clearTimeout(window.filaformsWidthTimer);
            window.filaformsWidthTimer = setTimeout(() => {
                const queue = window.filaformsWidthQueue;
                window.filaformsWidthQueue = {};

                // Send all queued updates
                Object.values(queue).forEach(item => {
                    item.wire.updateFieldWidth(item.sectionId, item.fieldId, item.width);
                });
            }, 500);
        },

        async toggleActive(active) {
            await $wire.toggleFieldActive(this.sectionId, this.fieldId, active);
        },

        async duplicateField() {
            await $wire.duplicateField(this.sectionId, this.fieldId);
        },

        editAdvanced() {
            $wire.mountFieldAction(this.sectionId, this.fieldId, 'edit');
        },

        deleteField() {
            $wire.mountFieldAction(this.sectionId, this.fieldId, 'delete');
        }
     }"
     @mouseenter="isHovered = true"
     @mouseleave="isHovered = false"
     @keydown.f2.window.prevent="if (!editing && isHovered) { startEditing(); }"
     @keydown.ctrl.enter.window.prevent="if (editing && isHovered) { await saveField(); }"
     @click.outside="if (editing) { cancelEditing(); }">

    <!-- Main Layout -->
    <div class="flex items-center justify-between gap-3">

        <!-- LEFT: Field Information -->
        <div class="flex items-center gap-2.5 flex-1 min-w-0">
            <!-- Drag Handle -->
            <button x-sortable-handle
                    x-show="!editing"
                    type="button"
                    class="opacity-0 group-hover:opacity-100 cursor-grab hover:cursor-grabbing text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-opacity"
                    :class="{ 'opacity-100': isHovered }">
                <x-filament::icon icon="heroicon-m-bars-3" class="w-4 h-4"/>
            </button>

            <!-- Field Type Badge -->
            <div class="flex-shrink-0" x-show="!editing">
                <x-filament::badge :color="$color" class="px-1.5 py-1" size="sm">
                    <x-filament::icon :icon="$icon" class="w-3.5 h-3.5"/>
                </x-filament::badge>
            </div>

            <!-- Field Details Container -->
            <div class="flex-1 min-w-0">

                <!-- DISPLAY MODE -->
                <div x-show="!editing" class="flex items-center gap-2">
                    <h4 @click="startEditing()"
                        @dblclick="startEditingSelectAll()"
                        class="text-sm font-medium text-gray-950 dark:text-white truncate cursor-pointer hover:text-primary-600 dark:hover:text-primary-400 transition-colors"
                        x-text="fieldLabel"
                        x-tooltip.raw="{{ __('filaforms::admin.tooltips.click_to_edit') }}">
                    </h4>

                    <!-- Status Badges -->
                    <div class="flex items-center gap-1">
                        <x-filament::badge color="danger" size="xs" x-show="fieldRequired">*</x-filament::badge>
                        @if(!$isActive)
                            <x-filament::badge color="warning" size="xs">{{ __('filaforms::admin.labels.hidden') }}</x-filament::badge>
                        @endif
                    </div>
                </div>

                <!-- EDIT MODE -->
                <div x-show="editing" x-cloak class="space-y-2">
                    <div class="flex items-center gap-2">
                        <div class="flex-1 relative">
                            <x-filament::input.wrapper :valid="true">
                                <x-filament::input
                                    type="text"
                                    size="sm"
                                    x-model="fieldLabel"
                                    ::disabled="saving"
                                    @keydown.enter.prevent="await saveField()"
                                    @keydown.escape.prevent="cancelEditing()"
                                    placeholder="{{ __('filaforms::admin.placeholders.enter_field_label') }}"
                                    x-ref="labelInput"
                                    ::class="{ 'opacity-50': saving }"
                                />
                            </x-filament::input.wrapper>
                            <div x-show="saving" class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                                <x-filament::loading-indicator class="h-4 w-4"/>
                            </div>
                        </div>

                        <div class="flex items-center gap-1">
                            <x-filament::button
                                size="xs"
                                color="primary"
                                ::disabled="saving || !isValid || !hasChanges"
                                @click="await saveField()">
                                <x-filament::loading-indicator x-show="saving" class="h-3 w-3 mr-1"/>
                                <x-filament::icon x-show="!saving" icon="heroicon-m-check" class="h-3 w-3 mr-1"/>
                                {{ __('filaforms::admin.buttons.save') }}
                            </x-filament::button>

                            <x-filament::button
                                size="xs"
                                color="gray"
                                outlined="true"
                                ::disabled="saving"
                                @click="cancelEditing()">
                                <x-filament::icon icon="heroicon-m-x-mark" class="h-3 w-3 mr-1"/>
                                {{ __('filaforms::admin.buttons.cancel') }}
                            </x-filament::button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <button type="button"
                                    :disabled="saving"
                                    @click="fieldRequired = !fieldRequired"
                                    class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-primary-600 focus:ring-offset-2"
                                    :class="fieldRequired ? 'bg-danger-600 dark:bg-danger-500' : 'bg-gray-200 dark:bg-gray-700'">
                                <span class="inline-block h-3 w-3 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                      :class="fieldRequired ? 'translate-x-5' : 'translate-x-1'"></span>
                            </button>
                            <span :class="fieldRequired ? 'text-danger-600' : 'text-gray-500'">{{ __('filaforms::admin.labels.required') }}</span>
                        </label>

                        <div class="flex items-center gap-2">
                            <span x-show="!fieldLabel.trim()" class="text-red-600">{{ __('filaforms::admin.labels.required') }}</span>
                            <span :class="{ 'text-red-600': fieldLabel.length > 255, 'text-amber-600': fieldLabel.length > 200 }">
                                <span x-text="fieldLabel.length"></span>/255
                            </span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- RIGHT: Action Buttons -->
            <div x-show="!editing"
                 class="relative flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity"
                 :class="{ 'opacity-100': isHovered }">

                {{-- Kept out of the layout flow deliberately. Revealing this control with
                     `display` reflowed the row, which truncated the very label the pointer
                     was heading for and gave the browser a layout change to re-anchor the
                     page scroll against. `visibility` keeps it unclickable until hovered
                     without ever moving anything. --}}
                @if($showWidthControl)
                    <div x-data="{
                            widths: [25, 33, 50, 66, 75, 100],
                            isSelected(width) {
                                return width <= parseInt(fieldWidth);
                            }
                         }"
                         class="invisible absolute right-full top-1/2 mr-2 h-6 w-20 -translate-y-1/2 rounded-md bg-white group-hover:visible dark:bg-gray-900"
                         :class="{ 'visible': isHovered }">
                        <div class="absolute w-20 flex opacity-70" style="z-index: 1">
                            <template x-for="(width, index) in widths" :key="index">
                                <div @click="setWidth(width)"
                                     class="h-6 flex-1 cursor-pointer bg-gray-200 hover:bg-gray-300 transition-colors"
                                     :class="{
                                         'rounded-l-md': index === 0,
                                         'rounded-r-md': index === widths.length - 1
                                     }">
                                    <div class="h-full w-full border-gray-300 transition-colors duration-200"
                                         :class="{
                                             'bg-primary-600 hover:bg-primary-600/80': isSelected(width),
                                             'rounded-l-md': index === 0 && isSelected(width),
                                             'rounded-r-md': index === widths.length - 1 && isSelected(width),
                                             'border-r': index !== widths.length - 1
                                         }"></div>
                                </div>
                            </template>
                        </div>
                        <div class="absolute w-full h-full font-semibold text-xs flex items-center justify-center text-black"
                             x-text="fieldWidth + '%'"></div>
                    </div>
                @endif

                @if($isActive)
                    <x-filament::icon-button
                        icon="heroicon-m-eye-slash"
                        size="sm"
                        color="warning"
                        tooltip="{{ __('filaforms::admin.tooltips.hide_field') }}"
                        @click="toggleActive(false)"
                    />
                @else
                    <x-filament::icon-button
                        icon="heroicon-m-eye"
                        size="sm"
                        color="success"
                        tooltip="{{ __('filaforms::admin.tooltips.show_field') }}"
                        @click="toggleActive(true)"
                    />
                @endif

                @if($fieldTypeData?->canDuplicate())
                    <x-filament::icon-button
                        icon="heroicon-m-document-duplicate"
                        size="sm"
                        color="gray"
                        tooltip="{{ __('filaforms::admin.tooltips.duplicate_field') }}"
                        @click="duplicateField()"
                    />
                @endif

                <x-filament::icon-button
                    icon="heroicon-m-pencil-square"
                    size="sm"
                    color="gray"
                    tooltip="{{ __('filaforms::admin.tooltips.advanced_edit') }}"
                    @click="editAdvanced()"
                />

                <x-filament::icon-button
                    icon="heroicon-m-trash"
                    size="sm"
                    color="danger"
                    tooltip="{{ __('filaforms::admin.tooltips.delete_field') }}"
                    @click="deleteField()"
                />
            </div>
        </div>
    </div>
</div>
