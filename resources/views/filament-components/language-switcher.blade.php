{{-- Only show our custom language switcher if the FilamentLanguageSwitch component isn't active --}}
@if(!class_exists('\BezhanSalleh\FilamentLanguageSwitch\Http\Livewire\FilamentLanguageSwitch'))
<div class="mt-2 border-t border-gray-200 dark:border-gray-700 pt-2">
    <div class="flex items-center justify-center space-x-2">
        @foreach (config('app.locales') as $locale => $name)
            <a 
                href="{{ route('locale.switch', ['locale' => $locale]) }}"
                @class([
                    'px-3 py-1.5 rounded-md text-sm font-medium',
                    'bg-primary-500 text-white' => $currentLocale == $locale,
                    'hover:bg-gray-500/10 focus:bg-gray-500/10 dark:hover:bg-gray-700 dark:focus:bg-gray-700' => $currentLocale != $locale,
                ])
            >
                {{ $name }}
            </a>
        @endforeach
    </div>
</div>
@endif
