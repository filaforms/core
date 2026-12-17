<div class="space-y-6">
    {{-- Search --}}
    <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
        <x-filament::input
            type="search"
            wire:model.live.debounce.300ms="search"
            :placeholder="__('filaforms::admin.templates.search_prompt')"
        />
    </x-filament::input.wrapper>

    {{-- Category filters --}}
    <div class="flex flex-wrap gap-2">
        <button
            type="button"
            wire:click="$set('activeCategory', '')"
            @class([
                'rounded-full px-3 py-1 text-xs font-medium transition',
                'bg-primary-600 text-white shadow-sm' => $activeCategory === '',
                'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-white/5 dark:text-gray-400 dark:hover:bg-white/10' => $activeCategory !== '',
            ])
        >
            {{ __('filaforms::admin.templates.category_all') }}
        </button>

        @foreach ($this->getCategories() as $category)
            <button
                type="button"
                wire:click="$set('activeCategory', '{{ $category }}')"
                @class([
                    'rounded-full px-3 py-1 text-xs font-medium transition',
                    'bg-primary-600 text-white shadow-sm' => $activeCategory === $category,
                    'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-white/5 dark:text-gray-400 dark:hover:bg-white/10' => $activeCategory !== $category,
                ])
            >
                {{ $category }}
            </button>
        @endforeach
    </div>

    {{-- Template cards grid --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($this->getFilteredTemplates() as $key => $template)
            <button
                type="button"
                wire:click="selectTemplate('{{ $key }}')"
                class="block w-full rounded-xl bg-white p-6 text-left shadow-sm ring-1 ring-gray-950/5 transition hover:shadow-md dark:bg-gray-900 dark:ring-white/10"
            >
                <div class="flex items-start gap-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-50 dark:bg-primary-500/10">
                        <x-filament::icon
                            :icon="$template['icon'] ?? 'heroicon-o-document'"
                            class="h-5 w-5 text-primary-600 dark:text-primary-400"
                        />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="truncate text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $template['name'] }}
                        </h3>
                        <p class="mt-1 line-clamp-2 text-sm text-gray-500 dark:text-gray-400">
                            {{ $template['description'] ?? '' }}
                        </p>
                        <div class="mt-3 flex items-center gap-3 text-xs text-gray-400 dark:text-gray-500">
                            <x-filament::badge color="gray" size="sm">
                                {{ $template['category'] ?? '' }}
                            </x-filament::badge>
                            <span>{{ $this->getFieldCount($template) }} {{ __('filaforms::admin.templates.fields') }}</span>
                        </div>
                    </div>
                </div>
            </button>
        @empty
            <div class="col-span-full py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                {{ __('filaforms::admin.templates.no_results') }}
            </div>
        @endforelse
    </div>
</div>
