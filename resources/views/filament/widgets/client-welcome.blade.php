<x-filament-widgets::widget>
    @php
        $user = auth()->user();

        $ordersCount = 0;
        $ticketsCount = 0;

        if ($user) {
            try {
                if (class_exists(\App\Models\ConsultationOrder::class) && \Illuminate\Support\Facades\Schema::hasColumn('consultation_orders', 'user_id')) {
                    $ordersCount = \App\Models\ConsultationOrder::where('user_id', $user->id)->count();
                }

                if (class_exists(\App\Models\ServiceTicket::class) && \Illuminate\Support\Facades\Schema::hasColumn('service_tickets', 'user_id')) {
                    $ticketsCount = \App\Models\ServiceTicket::where('user_id', $user->id)->count();
                }
            } catch (\Throwable) {
                $ordersCount = 0;
                $ticketsCount = 0;
            }
        }
    @endphp

    <div class="space-y-6">
        {{-- Banner Utama Portal Klien --}}
        <x-filament::section>
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-2 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 dark:bg-primary-500/10 dark:text-primary-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-primary-500"></span>
                        Portal Klien • Alfatih Solution
                    </div>

                    <h2 class="text-xl font-bold tracking-tight text-gray-950 dark:text-white">
                        Selamat Datang, {{ $user?->name ?? 'Klien' }}
                    </h2>

                    <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-400">
                        Kelola kebutuhan konsultasi IT, pantau progres servis perangkat, dan akses panduan terbaru langsung dari area anggota Anda.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        href="{{ url('/') }}"
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
                    >
                        <x-filament::icon icon="heroicon-o-home" class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                        Kembali ke Beranda
                    </a>

                    <a
                        href="{{ url('/berita') }}"
                        class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-500"
                    >
                        <x-filament::icon icon="heroicon-o-newspaper" class="h-4 w-4" />
                        Tutorial & Berita
                    </a>
                </div>
            </div>
        </x-filament::section>

        {{-- Ringkasan Status & Informasi Akun --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <x-filament::section>
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Order Konsultasi Saya</p>
                        <p class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">{{ $ordersCount }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Total pengajuan konsultasi Anda</p>
                    </div>
                    <div class="rounded-lg bg-primary-50 p-2.5 text-primary-600 dark:bg-primary-500/10 dark:text-primary-400">
                        <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="h-5 w-5" />
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Tiket Servis Saya</p>
                        <p class="mt-1 text-2xl font-bold text-gray-950 dark:text-white">{{ $ticketsCount }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Riwayat & status perangkat servis</p>
                    </div>
                    <div class="rounded-lg bg-info-50 p-2.5 text-info-600 dark:bg-info-500/10 dark:text-info-400">
                        <x-filament::icon icon="heroicon-o-wrench-screwdriver" class="h-5 w-5" />
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="flex items-start justify-between">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Status Akun</p>
                        <p class="mt-1 truncate text-base font-bold text-success-600 dark:text-success-400">Aktif • Anggota</p>
                        <p class="mt-1 truncate text-xs text-gray-500 dark:text-gray-400">{{ $user?->email ?? '-' }}</p>
                    </div>
                    <div class="rounded-lg bg-success-50 p-2.5 text-success-600 dark:bg-success-500/10 dark:text-success-400">
                        <x-filament::icon icon="heroicon-o-check-badge" class="h-5 w-5" />
                    </div>
                </div>
            </x-filament::section>
        </div>
    </div>
</x-filament-widgets::widget>