@props([
    'name',
    'class' => 'w-4 h-4',
    'strokeWidth' => null,
])

<i data-lucide="{{ $name }}" @if($strokeWidth) data-stroke-width="{{ $strokeWidth }}" @endif {{ $attributes->merge(['class' => $class . ' inline-block shrink-0 pointer-events-none']) }}></i>
