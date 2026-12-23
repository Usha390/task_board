@php
    $roleLabels = [
        'director' => 'Director',
        'head' => 'Department Head',
        'employee' => 'Employee',
    ];

    $inputClass = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 pr-16 text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white';
@endphp

<x-layouts.app title="My Profile">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold">My profile</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Your account details and password.</p>
        </div>

        {{-- Account details --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
            <div class="flex items-center gap-4">
                <div class="accent-gradient flex h-14 w-14 items-center justify-center rounded-full text-xl font-bold text-white">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="truncate text-lg font-bold">{{ $user->name }}</p>
                    <p class="truncate text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                </div>
            </div>

            <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-700/50">
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Role</dt>
                    <dd class="mt-1 font-bold">{{ $roleLabels[$user->role] ?? ucfirst($user->role) }}</dd>
                </div>
                <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-700/50">
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Department</dt>
                    <dd class="mt-1 font-bold">{{ $user->department?->name ?? 'Not assigned' }}</dd>
                </div>
            </dl>

            @unless ($user->isDirector())
                <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                    Your name, email and department are managed by the Director.
                </p>
            @endunless
        </div>

        {{-- Change password --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
            <h2 class="text-lg font-bold">Change password</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                This is optional. You can keep the password you were given, but you can change it whenever you like.
            </p>

            <form method="POST" action="{{ route('profile.password') }}" class="mt-5 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Current password</label>
                    <div class="relative mt-1">
                        <input id="current_password" type="password" name="current_password" required
                               autocomplete="current-password" class="{{ $inputClass }}">
                        <button type="button" data-toggle-password="current_password"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">Show</button>
                    </div>
                    @error('current_password')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">New password</label>
                    <div class="relative mt-1">
                        <input id="password" type="password" name="password" required minlength="8"
                               autocomplete="new-password" class="{{ $inputClass }}">
                        <button type="button" data-toggle-password="password"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">Show</button>
                    </div>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">At least 8 characters, and different from your current password.</p>
                    @error('password')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Confirm new password</label>
                    <div class="relative mt-1">
                        <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                               autocomplete="new-password" class="{{ $inputClass }}">
                        <button type="button" data-toggle-password="password_confirmation"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">Show</button>
                    </div>
                </div>

                <button type="submit"
                        class="accent-gradient rounded-lg px-5 py-2 font-semibold text-white shadow-sm hover:opacity-90">
                    Update password
                </button>
            </form>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                const show = input.type === 'password';

                input.type = show ? 'text' : 'password';
                button.textContent = show ? 'Hide' : 'Show';
            });
        });
    </script>
</x-layouts.app>