<x-filament-panels::page>
    <div class="rounded-xl border border-danger-500/30 bg-white p-6 dark:bg-gray-900 space-y-4">
        <div class="flex items-center gap-3">
            <span class="rounded-lg bg-danger-500/10 px-3 py-1 text-sm font-bold text-danger-600 dark:text-danger-400">
                403 FORBIDDEN
            </span>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                Anda tidak memiliki izin untuk mengakses halaman atau aksi ini.
            </h2>
        </div>

        <p class="text-sm text-gray-600 dark:text-gray-400">
            Jika Anda yakin seharusnya punya akses (misalnya setelah update role atau Filament Shield), minta admin menyinkronkan permission atau reset cache.
        </p>

        @if ($requestedUrl !== '')
            <div class="rounded-lg bg-gray-100 px-3 py-2 font-mono text-xs text-gray-700 dark:bg-gray-800 dark:text-gray-300 break-all">
                URL: {{ $requestedUrl }}
            </div>
        @endif
    </div>
</x-filament-panels::page>