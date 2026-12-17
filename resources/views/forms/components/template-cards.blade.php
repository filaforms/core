@php
    $id = $getId();
    $isDisabled = $isDisabled();
    $statePath = $getStatePath();
    $state = $getState();

    // Simple data preparation
    $options = $getOptions();
    $descriptions = $getCardDescriptions();
    $categories = $getCardCategories();
    $extras = $getCardExtras();
    $icons = $getCardIcons();
@endphp

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
    class="h-full flex flex-col"
    x-data="{
        search: '',
        hasResults: true,
        selectedValue: '{{ $state }}',

        init() {
            this.$watch('search', () => {
                this.filterTemplates();
            });
            this.$nextTick(() => {
                this.$refs.searchInput?.focus();
            });
        },

        filterTemplates() {
            const searchLower = this.search.toLowerCase().trim();
            const cards = this.$el.querySelectorAll('.template-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const text = card.dataset.searchText || '';
                const isVisible = searchLower === '' || text.includes(searchLower);
                card.style.display = isVisible ? '' : 'none';
                if (isVisible) visibleCount++;
            });

            this.hasResults = visibleCount > 0;
        },

        selectTemplate(value) {
            this.selectedValue = value;
        }
    }"
>
    @if ($isSearchable())
        <div class="mb-4 flex-shrink-0">
            <x-filament::input.wrapper>
                <x-filament::input
                    type="search"
                    x-model="search"
                    x-ref="searchInput"
                    placeholder="{{ $getSearchPrompt() }}"
                    class="!border-0 !ring-0 !shadow-none"
                />
                <x-slot name="prefix">
                    <x-filament::icon
                        icon="heroicon-s-magnifying-glass"
                        class="w-5 h-5 text-gray-400"
                    />
                </x-slot>
            </x-filament::input.wrapper>
        </div>
    @endif

    <!-- Templates Grid Container -->
    <div class="flex-1 min-h-0 overflow-y-auto">
        <!-- Empty State -->
        <div x-show="search !== '' && !hasResults" class="flex flex-col items-center justify-center py-20 px-6">
            <div class="w-16 h-16 mb-4 rounded-2xl bg-gray-50 dark:bg-gray-800/50 flex items-center justify-center">
                <x-filament::icon
                    icon="heroicon-o-magnifying-glass"
                    class="w-7 h-7 text-gray-400 dark:text-gray-500"
                />
            </div>

            <h3 class="text-base font-medium text-gray-900 dark:text-gray-100 mb-1">
                {{ __('filaforms::admin.empty_states.no_templates_found') }}
            </h3>

            <p class="text-sm text-gray-500 dark:text-gray-400 mb-6 text-center max-w-sm">
                {{ __('filaforms::admin.empty_states.no_templates_match_prefix') }} "<span x-text="search" class="font-medium text-gray-700 dark:text-gray-300"></span>". {{ __('filaforms::admin.empty_states.no_templates_match_suffix') }}
            </p>

            <button
                type="button"
                @click="search = ''; $refs.searchInput?.focus()"
                class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800/50 rounded-lg transition-all duration-200"
            >
                <x-filament::icon
                    icon="heroicon-s-arrow-path"
                    class="w-4 h-4"
                />
                {{ __('filaforms::admin.buttons.clear_search') }}
            </button>
        </div>

        <!-- Templates Grid -->
        <div
            x-show="search === '' || hasResults"
            class="grid gap-4 grid-cols-1 md:grid-cols-2 lg:grid-cols-3 p-3"
        >
            @foreach ($options as $value => $label)
                @php
                    $isOptionSelected = (string) $state === (string) $value;
                    $description = $descriptions[$value] ?? '';
                    $extra = $extras[$value] ?? '';
                    $icon = $icons[$value] ?? '';
                    $category = $categories[$value] ?? '';
                    $searchText = strtolower($label . ' ' . $description . ' ' . $category);
                @endphp

                <label
                    class="template-card group relative cursor-pointer"
                    data-search-text="{{ $searchText }}"
                    @click="selectTemplate('{{ $value }}')"
                >
                    <input
                        type="radio"
                        id="{{ $id }}-{{ $value }}"
                        name="{{ $id }}"
                        value="{{ $value }}"
                        wire:model="{{ $statePath }}"
                        @disabled($isDisabled)
                        class="peer sr-only"
                    />

                    <div
                        :class="{
                            'border-primary-600 dark:border-primary-500 bg-primary-50 dark:bg-primary-950 shadow-lg ring-1 ring-primary-600/10 dark:ring-primary-500/20': selectedValue === '{{ $value }}',
                            'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900': selectedValue !== '{{ $value }}',
                            'opacity-70 cursor-not-allowed': {{ $isDisabled ? 'true' : 'false' }},
                            'hover:border-gray-400 dark:hover:border-gray-500 hover:shadow-md': !{{ $isDisabled ? 'true' : 'false' }} && selectedValue !== '{{ $value }}'
                        }"
                        class="flex flex-col h-full p-5 border rounded-xl transition-all duration-200"
                    >
                        <div
                            x-show="selectedValue === '{{ $value }}'"
                            class="absolute -top-2 -right-2 w-6 h-6 bg-primary-600 dark:bg-primary-500 rounded-full flex items-center justify-center"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 scale-75"
                            x-transition:enter-end="opacity-100 scale-100"
                        >
                            <x-filament::icon
                                icon="heroicon-s-check"
                                class="w-3.5 h-3.5 text-white"
                            />
                        </div>

                        <!-- Header -->
                        <div class="flex items-start space-x-3 mb-3">
                            @if ($icon)
                                <div
                                    :class="{
                                        'bg-primary-100 dark:bg-primary-900': selectedValue === '{{ $value }}',
                                        'bg-gray-100 dark:bg-gray-800': selectedValue !== '{{ $value }}'
                                    }"
                                    class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 transition-colors duration-200"
                                >
                                    <x-filament::icon
                                        :icon="$icon"
                                        class="w-5 h-5 transition-colors duration-200"
                                        x-bind:class="{
                                            'text-primary-600 dark:text-primary-400': selectedValue === '{{ $value }}',
                                            'text-gray-500 dark:text-gray-400': selectedValue !== '{{ $value }}'
                                        }"
                                    />
                                </div>
                            @endif

                            <div class="flex-1 min-w-0">
                                <h3
                                    :class="{
                                        'text-primary-900 dark:text-primary-100': selectedValue === '{{ $value }}',
                                        'text-gray-900 dark:text-gray-100': selectedValue !== '{{ $value }}'
                                    }"
                                    class="font-semibold text-sm leading-tight transition-colors duration-200"
                                >
                                    {{ $label }}
                                </h3>

                                @if ($category)
                                    <div class="mt-1">
                                        <span
                                            x-bind:class="{
                                                'bg-primary-100 text-primary-800 dark:bg-primary-900 dark:text-primary-200': selectedValue === '{{ $value }}',
                                                'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200': selectedValue !== '{{ $value }}'
                                            }"
                                            class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium transition-colors duration-200"
                                        >
                                            {{ $category }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Description -->
                        @if ($description)
                            <p
                                :class="{
                                    'text-primary-700 dark:text-primary-300': selectedValue === '{{ $value }}',
                                    'text-gray-600 dark:text-gray-400': selectedValue !== '{{ $value }}'
                                }"
                                class="text-xs leading-relaxed mb-3 flex-1 transition-colors duration-200"
                            >
                                {{ $description }}
                            </p>
                        @endif

                        <!-- Extra info -->
                        @if ($extra)
                            <div class="mt-auto pt-2 border-t border-gray-200 dark:border-gray-600">
                                <p
                                    :class="{
                                        'text-primary-600 dark:text-primary-400': selectedValue === '{{ $value }}',
                                        'text-gray-500 dark:text-gray-400': selectedValue !== '{{ $value }}'
                                    }"
                                    class="text-xs font-medium transition-colors duration-200"
                                >
                                    {{ $extra }}
                                </p>
                            </div>
                        @endif
                    </div>
                </label>
            @endforeach
        </div>
    </div>
</x-dynamic-component>