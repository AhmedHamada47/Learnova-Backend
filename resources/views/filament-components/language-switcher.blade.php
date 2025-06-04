{{-- Enhanced Language Switcher Component --}}
{{-- resources/views/filament-components/language-switcher.blade.php --}}
@php
    use Illuminate\Support\Facades\Route;
@endphp

<div class="mt-2 border-t border-gray-200 dark:border-gray-700 pt-2">
    <div class="flex items-center justify-center space-x-2 rtl:space-x-reverse">
        <div class="flex items-center text-xs text-gray-500 dark:text-gray-400 mb-1">
            <svg class="w-4 h-4 mr-1 rtl:mr-0 rtl:ml-1" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M7 2a1 1 0 011 1v1h3a1 1 0 110 2H9.578a18.87 18.87 0 01-1.724 4.78c.29.354.596.696.914 1.026a1 1 0 11-1.44 1.389c-.188-.196-.373-.396-.554-.6a19.098 19.098 0 01-3.107 3.567 1 1 0 01-1.334-1.49 17.087 17.087 0 003.13-3.733 18.992 18.992 0 01-1.487-2.494 1 1 0 111.79-.89c.234.47.489.928.764 1.372.417-.934.752-1.913.997-2.927H3a1 1 0 110-2h3V3a1 1 0 011-1zm6 6a1 1 0 01.894.553l2.991 5.982a.869.869 0 01.02.037l.99 1.98a1 1 0 11-1.79.895L15.383 16h-4.764l-.724 1.447a1 1 0 11-1.79-.894l.99-1.98.019-.038 2.99-5.982A1 1 0 0113 8zm-1.382 6h2.764L13 11.236 11.618 14z" clip-rule="evenodd"/>
            </svg>
            {{ __('filament/general.language') }}
        </div>
    </div>
    
    <div class="flex items-center justify-center space-x-2 rtl:space-x-reverse mt-1">
        @foreach (config('app.locales') as $locale => $name)
            @php
                $routeName = 'locale.switch';
                $routeExists = Route::has($routeName);
            @endphp
            
            @if($routeExists)
                <a 
                    href="{{ route($routeName, ['locale' => $locale]) }}"
            @else
                <a 
                    href="{{ url('language/' . $locale) }}"
            @endif
                @class([
                    'px-3 py-1.5 rounded-md text-sm font-medium transition-all duration-200 flex items-center space-x-1 rtl:space-x-reverse',
                    'bg-primary-500 text-white shadow-md transform scale-105' => $currentLocale == $locale,
                    'hover:bg-gray-500/10 focus:bg-gray-500/10 dark:hover:bg-gray-700 dark:focus:bg-gray-700 text-gray-600 dark:text-gray-300 hover:text-gray-800 dark:hover:text-gray-100' => $currentLocale != $locale,
                ])
                title="{{ __('filament/general.switch_to', ['language' => $name]) }}"
            >
                {{-- Language flags or icons --}}
                @if($locale === 'ar')
                    <span class="text-base">🇸🇦</span>
                @elseif($locale === 'en')
                    <span class="text-base">🇺🇸</span>
                @endif
                
                <span>{{ $name }}</span>
                
                {{-- Active indicator --}}
                @if($currentLocale == $locale)
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    </svg>
                @endif
            </a>
        @endforeach
    </div>
    
    {{-- Direction indicator for Arabic --}}
    @if(app()->getLocale() === 'ar')
        <div class="text-center mt-1">
            <span class="text-xs text-gray-400 dark:text-gray-500">{{ __('filament/general.rtl_mode_active') }}</span>
        </div>
    @endif
</div>

{{-- Custom CSS for better RTL support --}}
<style>
    .rtl {
        direction: rtl;
    }
    
    .rtl .fi-sidebar-nav {
        direction: rtl;
    }
    
    .rtl .fi-sidebar-nav-item-label {
        text-align: right;
    }
    
    /* Fix for Filament RTL spacing */
    [dir="rtl"] .space-x-2 > * + * {
        margin-right: 0.5rem;
        margin-left: 0;
    }
    
    [dir="rtl"] .space-x-reverse > * + * {
        margin-left: 0.5rem;
        margin-right: 0;
    }
</style>
