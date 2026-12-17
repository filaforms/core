@php
    $statePath = $getStatePath();
    $isDisabled = $isDisabled();
    $isDarkMode = 'document.documentElement.classList.contains(\'dark\')';
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            pad: null,
            isEmpty: true,
            isDark: {{ $isDarkMode }},
            resizeTimeout: null,
            config: {
                statePath: @js($statePath),
                penColor: @js($penColor),
                darkPenColor: @js($darkPenColor),
                strokeMinWidth: @js($strokeMinWidth),
                strokeMaxWidth: @js($strokeMaxWidth),
                confirmClear: @js($confirmClear),
            },
            async init() {
                await this.$nextTick();
                await this.loadSignaturePad();
                this.setupPad();
                this.observeDarkMode();
            },
            loadSignaturePad() {
                return new Promise((resolve) => {
                    if (typeof SignaturePad !== 'undefined') return resolve();
                    if (document.querySelector('script[data-signature-pad]')) {
                        const check = setInterval(() => {
                            if (typeof SignaturePad !== 'undefined') { clearInterval(check); resolve(); }
                        }, 50);
                        return;
                    }
                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/signature_pad@5.1.2/dist/signature_pad.umd.min.js';
                    script.integrity = 'sha384-oazhhUxOpNZqf88N8kvQCzj5IzLdcLFAFbjlZDAuh4EZNyXiNoPlam/0EwVN3McI';
                    script.crossOrigin = 'anonymous';
                    script.setAttribute('data-signature-pad', 'true');
                    script.onload = resolve;
                    document.head.appendChild(script);
                });
            },
            setupPad() {
                const canvas = this.$refs.canvas;
                if (!canvas) return;
                this.resizeCanvas();
                this.pad = new SignaturePad(canvas, {
                    penColor: this.isDark ? this.config.darkPenColor : this.config.penColor,
                    backgroundColor: 'rgba(0,0,0,0)',
                    minWidth: this.config.strokeMinWidth,
                    maxWidth: this.config.strokeMaxWidth,
                });
                const sig = this.$wire.get(this.config.statePath);
                if (sig) { this.pad.fromDataURL(sig); this.isEmpty = false; }
                this.pad.addEventListener('endStroke', () => {
                    this.$wire.set(this.config.statePath, this.pad.toDataURL('image/png'));
                    this.isEmpty = this.pad.isEmpty();
                });
                window.addEventListener('resize', () => {
                    clearTimeout(this.resizeTimeout);
                    this.resizeTimeout = setTimeout(() => this.resizeCanvas(), 150);
                });
            },
            observeDarkMode() {
                new MutationObserver(() => {
                    const nowDark = {{ $isDarkMode }};
                    if (nowDark !== this.isDark) {
                        this.isDark = nowDark;
                        if (this.pad) this.pad.penColor = nowDark ? this.config.darkPenColor : this.config.penColor;
                    }
                }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
            },
            resizeCanvas() {
                const canvas = this.$refs.canvas;
                const container = this.$refs.container;
                if (!canvas || !container) return;
                const ratio = Math.max(window.devicePixelRatio, 1);
                canvas.width = container.offsetWidth * ratio;
                canvas.height = container.offsetHeight * ratio;
                canvas.getContext('2d').scale(ratio, ratio);
                if (this.pad) {
                    const sig = this.$wire.get(this.config.statePath);
                    if (sig) this.pad.fromDataURL(sig);
                }
            },
            clear() {
                if (this.config.confirmClear && !confirm(@js(__('filaforms::public.confirmations.clear_signature')))) return;
                if (this.pad) { this.pad.clear(); this.$wire.set(this.config.statePath, null); this.isEmpty = true; }
            },
            undo() {
                if (!this.pad) return;
                const data = this.pad.toData();
                if (data.length) {
                    data.pop();
                    this.pad.fromData(data);
                    this.isEmpty = this.pad.isEmpty();
                    this.$wire.set(this.config.statePath, this.isEmpty ? null : this.pad.toDataURL('image/png'));
                }
            }
        }"
        wire:ignore
        class="w-full"
    >
        <div
            x-ref="container"
            class="relative rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden"
            style="height: {{ $canvasHeight }}px;"
            x-bind:style="{ backgroundColor: isDark ? @js($darkBackgroundColor) : @js($backgroundColor) }"
        >
            {{-- Placeholder text positioned behind canvas (z-10) so it doesn't block interaction --}}
            <div
                x-show="isEmpty"
                x-transition:leave.opacity.duration.200ms
                class="absolute top-0 left-0 w-full h-full z-10 flex items-center justify-center pointer-events-none select-none text-gray-400 dark:text-gray-500"
            >
                {{ $placeholder }}
            </div>

            <canvas
                x-ref="canvas"
                class="absolute inset-0 z-20 w-full h-full touch-none cursor-crosshair"
                @if($isDisabled) style="pointer-events: none; opacity: 0.6;" @endif
            ></canvas>
        </div>

        @if(!$isDisabled && ($showClearButton || $showUndoButton))
            <div class="flex gap-2 mt-2">
                @if($showUndoButton)
                    <button
                        type="button"
                        x-on:click="undo()"
                        x-bind:disabled="isEmpty"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        <x-filament::icon icon="heroicon-o-arrow-uturn-left" class="w-4 h-4" />
                        {{ __('filaforms::public.buttons.undo') }}
                    </button>
                @endif

                @if($showClearButton)
                    <button
                        type="button"
                        x-on:click="clear()"
                        x-bind:disabled="isEmpty"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        <x-filament::icon icon="heroicon-o-trash" class="w-4 h-4" />
                        {{ __('filaforms::public.buttons.clear') }}
                    </button>
                @endif
            </div>
        @endif
    </div>
</x-dynamic-component>
