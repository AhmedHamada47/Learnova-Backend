@props([
    'disabled' => false,
    'id' => null,
    'name' => null,
    'placeholder' => null,
    'readonly' => false,
    'required' => false,
    'type' => 'text',
    'value' => null,
])

<input
    {{ $attributes->class([
        'fi-input block w-full border-none bg-transparent py-1.5 text-base text-gray-950 outline-none placeholder:text-gray-400 focus:ring-0 disabled:text-gray-500 disabled:[-webkit-text-fill-color:theme(colors.gray.500)] disabled:placeholder:[-webkit-text-fill-color:theme(colors.gray.400)] dark:text-white dark:placeholder:text-gray-500 dark:disabled:text-gray-400 dark:disabled:[-webkit-text-fill-color:theme(colors.gray.400)] dark:disabled:placeholder:[-webkit-text-fill-color:theme(colors.gray.500)] sm:text-sm sm:leading-6',
    ]) }}
    @disabled($disabled)
    @if ($id) id="{{ $id }}" @endif
    @if ($name) name="{{ $name }}" @endif
    @if ($placeholder) placeholder="{{ $placeholder }}" @endif
    @readonly($readonly)
    @required($required)
    type="{{ $type }}"
    @if ($value !== null) value="{{ $value }}" @endif
/>
