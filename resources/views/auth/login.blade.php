<x-layouts.app title="Вхід">
    <h1 class="text-2xl font-semibold">Вхід</h1>

    <form class="mt-6 max-w-sm space-y-4">
        <div>
            <label for="email" class="block text-sm font-medium">Email</label>
            <input type="email" id="email" autocomplete="username"
                   class="mt-1 w-full rounded border border-gray-300 bg-white px-3 py-2">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium">Пароль</label>
            <input type="password" id="password" autocomplete="current-password"
                   class="mt-1 w-full rounded border border-gray-300 bg-white px-3 py-2">
        </div>

        <button type="button" class="rounded bg-gray-900 px-4 py-2 text-white">Увійти</button>
    </form>
</x-layouts.app>
