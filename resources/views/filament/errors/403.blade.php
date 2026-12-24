<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $status ?? 403 }} Forbidden - Alfatih Solution</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gray-950 text-gray-100 flex items-center justify-center p-6">
    <div class="w-full max-w-xl rounded-2xl border border-red-500/30 bg-gray-900 p-8 shadow-xl space-y-5">
        <div class="inline-flex items-center rounded-lg bg-red-500/15 px-3 py-1 text-sm font-bold text-red-400">
            {{ $status ?? 403 }} FORBIDDEN
        </div>

        <h1 class="text-2xl font-semibold text-white">
            Akses Ditolak
        </h1>

        <p class="text-sm text-gray-300 leading-relaxed">
            {{ $message ?? 'Anda tidak memiliki izin untuk mengakses halaman atau aksi ini.' }}
        </p>

        @if (!empty($requestedUrl))
            <div class="rounded-lg bg-gray-950 border border-gray-800 px-3 py-2 font-mono text-xs text-gray-400 break-all">
                {{ $requestedUrl }}
            </div>
        @endif

        @if (!empty($canResetCache))
            <p class="text-xs text-amber-300/90">
                Tip Super Admin: jika permission baru saja diubah, jalankan reset permission cache lewat Server Tools atau CLI/SSH.
            </p>
        @endif

        <div class="flex flex-wrap gap-3 pt-2">
            <a
                href="{{ $panelUrl ?? url('/admin') }}"
                class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-gray-950 hover:bg-amber-400 transition"
            >
                Kembali ke Admin
            </a>

            <button
                type="button"
                onclick="window.history.length > 1 ? history.back() : (window.location.href = '{{ $panelUrl ?? url('/admin') }}')"
                class="rounded-lg border border-gray-700 px-4 py-2 text-sm font-medium text-gray-200 hover:bg-gray-800 transition"
            >
                Kembali
            </button>

            <a
                href="{{ $homeUrl ?? url('/') }}"
                class="rounded-lg border border-gray-700 px-4 py-2 text-sm font-medium text-gray-200 hover:bg-gray-800 transition"
            >
                Home
            </a>

            <a
                href="{{ $tutorialUrl ?? url('/tutorial') }}"
                class="rounded-lg border border-sky-500/40 bg-sky-500/10 px-4 py-2 text-sm font-medium text-sky-300 hover:bg-sky-500/20 transition"
            >
                Tutorial
            </a>
        </div>
    </div>
</body>
</html>