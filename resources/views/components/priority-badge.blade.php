@props(['priority'])

@php
    $styles = [
        'high' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
        'medium' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
        'low' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
    ];

    $class = $styles[$priority] ?? $styles['medium'];
@endphp

<span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $class }}">{{ ucfirst($priority) }}</span>