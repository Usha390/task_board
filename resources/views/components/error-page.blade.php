@props(['code', 'title', 'message'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} - {{ $title }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @if (file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="flex min-h-screen items-center justify-center bg-gray-100 px-4 text-gray-900 dark:bg-gray-900 dark:text-gray-100">
    <div class="w-full max-w-md rounded-2xl bg-white p-10 text-center shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
        <p class="text-6xl font-extrabold text-gray-300 dark:text-gray-600">{{ $code }}</p>
        <h1 class="mt-4 text-2xl font-extrabold">{{ $title }}</h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">{{ $message }}</p>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ url('/') }}"
               class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                Go to {{ config('app.name') }}
            </a>
            <a href="javascript:history.back()"
               class="rounded-lg border border-gray-300 px-5 py-2 text-sm font-semibold hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-700">
                Go back
            </a>
        </div>
    </div>
</body>
</html>