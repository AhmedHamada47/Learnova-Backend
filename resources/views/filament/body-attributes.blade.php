@php
    $locale = app()->getLocale();
    $direction = $locale === 'ar' ? 'rtl' : 'ltr';
@endphp

<body 
    class="filament-body" 
    dir="{{ $direction }}"
    @if($locale === 'ar')
        style="text-align: right;"
    @endif
>