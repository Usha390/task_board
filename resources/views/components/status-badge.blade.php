@props(['status'])

@php
    $styles = [
        'todo' => ['To Do', 'bg-slate-100 text-slate-700 dark:bg-slate-500/20 dark:text-slate-300'],
        'in_progress' => ['In Progress', 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300'],
        'review' => ['In Review', 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300'],
        'done' => ['Done', 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300'],
    ];

    [$label, $class] = $styles[$status] ?? $styles['todo'];
@endphp

<span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $class }}">{{ $label }}</span>