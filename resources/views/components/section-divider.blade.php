<div class="w-full py-4">
    @if(empty($text))
        <hr class="border-gray-200 dark:border-gray-700" />
    @else
        <div class="relative">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-gray-200 dark:border-gray-700"></div>
            </div>
            <div class="relative flex justify-center text-sm">
                <span class="bg-white dark:bg-gray-900 px-3 text-gray-500 dark:text-gray-400 font-medium">
                    {{ $text }}
                </span>
            </div>
        </div>
    @endif
</div>