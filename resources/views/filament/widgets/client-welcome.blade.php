<x-filament-widgets::widget>
    @php
        $user = auth()->user();
        $company = class_exists(\App\Models\CompanyProfile::class)
            ? \App\Models\CompanyProfile::first()
            : null;

        $ordersCount = 0;
        $activeOrdersCount = 0;
        $ticketsCount = 0;
        $activeTicketsCount = 0;
        $recentActivities = collect();

        if ($user) {
            try {
                // 1. Data Order Konsultasi milik user
                if (class_exists(\App\Models\ConsultationOrder::class) && \Illuminate\Support\Facades\Schema::hasTable('consultation_orders')) {
                    $orderQuery = \App\Models\ConsultationOrder::query();

                    if (\Illuminate\Support\Facades\Schema::hasColumn('consultation_orders', 'user_id')) {
                        $orderQuery->where('user_id', $user->id);
                    } elseif (\Illuminate\Support\Facades\Schema::hasColumn('consultation_orders', 'email')) {
                        $orderQuery->where('email', $user->email);
                    } else {
                        $orderQuery->whereRaw('1 = 0');
                    }

                    $orders = (clone $orderQuery)->latest()->get();
                    $ordersCount = $orders->count();
                    $activeOrdersCount = $orders->filter(fn ($o) => ! in_array(strtolower((string) ($o->status ?? '')), ['selesai', 'completed', 'cancelled', 'batal'], true))->count();

                    foreach ($orders->take(5) as $order) {
                        $recentActivities->push([
                            'layanan' => 'Konsultasi IT',
                            'keterangan' => $order->layanan ?? $order->judul ?? $order->kebutuhan ?? $order->pesan ?? ('Pengajuan Konsultasi #' . $order->id),
                            'tanggal' => optional($order->created_at)->translatedFormat('d M Y') ?? '-',
                            'timestamp' => optional($order->created_at)->timestamp ?? 0,
                            'status' => ucfirst((string) ($order->status ?? 'Diproses')),
                        ]);
                    }
                }

                // 2. Data Tiket Servis milik user
                if (class_exists(\App\Models\ServiceTicket::class) && \Illuminate\Support\Facades\Schema::hasTable('service_tickets')) {
                    $ticketQuery = \App\Models\ServiceTicket::query();

                    if (\Illuminate\Support\Facades\Schema::hasColumn('service_tickets', 'user_id')) {
                        $ticketQuery->where('user_id', $user->id);
                    } elseif (\Illuminate\Support\Facades\Schema::hasColumn('service_tickets', 'customer_email')) {
                        $ticketQuery->where('customer_email', $user->email);
                    } elseif (\Illuminate\Support\Facades\Schema::hasColumn('service_tickets', 'email')) {
                        $ticketQuery->where('email', $user->email);
                    } else {
                        $ticketQuery->whereRaw('1 = 0');
                    }

                    $tickets = (clone $ticketQuery)->latest()->get();
                    $ticketsCount = $tickets->count();
                    $activeTicketsCount = $tickets->filter(fn ($t) => ! in_array(strtolower((string) ($t->status ?? '')), ['selesai', 'completed', 'diambil', 'cancelled', 'batal'], true))->count();

                    foreach ($tickets->take(5) as $ticket) {
                        $recentActivities->push([
                            'layanan' => 'Tiket Servis',
                            'keterangan' => $ticket->keluhan ?? $ticket->perangkat ?? $ticket->judul ?? ('Tiket Servis #' . ($ticket->kode_tiket ?? $ticket->id)),
                            'tanggal' => optional($ticket->created_at)->translatedFormat('d M Y') ?? '-',
                            'timestamp' => optional($ticket->created_at)->timestamp ?? 0,
                            'status' => ucfirst((string) ($ticket->status ?? 'Diproses')),
                        ]);
                    }
                }

                $recentActivities = $recentActivities
                    ->sortByDesc('timestamp')
                    ->take(5)
                    ->values();
            } catch (\Throwable) {
                $recentActivities = collect();
            }
        }

        // Link WhatsApp CS dari CompanyProfile
        $rawWa = preg_replace('/[^0-9]/', '', (string) ($company->whatsapp ?? $company->telepon ?? $company->no_hp ?? ''));
        if (str_starts_with($rawWa, '0')) {
            $rawWa = '62' . substr($rawWa, 1);
        }
        $waText = urlencode('Halo Admin ' . ($company->nama_perusahaan ?? 'Alfatih Solution') . ', saya ' . ($user?->name ?? 'Klien') . ' ingin berkonsultasi.');
        $waUrl = $rawWa !== '' ? "https://wa.me/{$rawWa}?text={$waText}" : url('/#kontak');

        $consultUrl = \Illuminate\Support\Facades\Route::has('konsultasi.create')
            ? route('konsultasi.create')
            : url('/#konsultasi');

        $serviceUrl = \Illuminate\Support\Facades\Route::has('servis.create')
            ? route('servis.create')
            : url('/#layanan');
    @endphp

    <div class="space-y-6">
        {{-- 1. Hero Banner Portal Klien --}}
        <div style="background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%); border: 1px solid #c7d2fe;"
             class="rounded-2xl p-6 shadow-xs">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-2">
                    <span style="background:#ffffff; color:#4338ca; border:1px solid #c7d2fe;"
                          class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-bold shadow-2xs">
                        <span style="background:#4f46e5;" class="h-1.5 w-1.5 rounded-full"></span>
                        Portal Klien • {{ $company->nama_perusahaan ?? 'Alfatih Solution' }}
                    </span>

                    <h2 class="text-2xl font-bold tracking-tight text-slate-900">
                        Selamat Datang, {{ ucwords($user?->name ?? 'Klien') }} 👋
                    </h2>

                    <p class="max-w-2xl text-sm text-slate-600">
                        Kelola kebutuhan konsultasi IT, pantau progres servis perangkat, dan akses panduan terbaru langsung dari area anggota Anda.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="{{ url('/') }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50">
                        <x-heroicon-o-home class="h-4 w-4 text-slate-500" />
                        <span>Kembali ke Beranda</span>
                    </a>

                    <a href="{{ url('/berita') }}"
                       style="background:#4f46e5;"
                       class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:opacity-95">
                        <x-heroicon-o-newspaper class="h-4 w-4" />
                        <span>Tutorial & Berita</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- 2. Tiga Kartu Ringkasan Akun --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            {{-- Order Konsultasi Saya --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Order Konsultasi Saya</p>
                        <p class="mt-1.5 text-3xl font-extrabold text-slate-900">{{ $ordersCount }}</p>
                        <p class="mt-1 text-xs text-slate-500">Total pengajuan konsultasi Anda</p>
                        <div class="mt-3">
                            <span style="background:#eef2ff; color:#4338ca;"
                                  class="inline-flex items-center rounded-md px-2.5 py-0.5 text-[11px] font-semibold">
                                {{ $activeOrdersCount > 0 ? $activeOrdersCount . ' Aktif / Diproses' : 'Tidak ada antrean aktif' }}
                            </span>
                        </div>
                    </div>
                    <div style="background:#eef2ff; color:#4f46e5;" class="rounded-xl p-2.5 shrink-0">
                        <x-heroicon-o-chat-bubble-left-right class="h-5 w-5" />
                    </div>
                </div>
            </div>

            {{-- Tiket Servis Saya --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Tiket Servis Saya</p>
                        <p class="mt-1.5 text-3xl font-extrabold text-slate-900">{{ $ticketsCount }}</p>
                        <p class="mt-1 text-xs text-slate-500">Riwayat & status perangkat servis</p>
                        <div class="mt-3">
                            <span style="background:#fef3c7; color:#b45309;"
                                  class="inline-flex items-center rounded-md px-2.5 py-0.5 text-[11px] font-semibold">
                                {{ $activeTicketsCount > 0 ? $activeTicketsCount . ' Dalam Pengerjaan' : 'Tidak ada perangkat aktif' }}
                            </span>
                        </div>
                    </div>
                    <div style="background:#fef3c7; color:#d97706;" class="rounded-xl p-2.5 shrink-0">
                        <x-heroicon-o-wrench-screwdriver class="h-5 w-5" />
                    </div>
                </div>
            </div>

            {{-- Status Akun --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-500">Status Akun</p>
                        <p class="mt-1.5 text-xl font-extrabold text-slate-900">Aktif • Anggota</p>
                        <p class="mt-1 truncate text-xs text-slate-500">{{ $user?->email ?? '-' }}</p>
                        <div class="mt-3">
                            <span style="background:#ecfdf5; color:#047857;"
                                  class="inline-flex items-center rounded-md px-2.5 py-0.5 text-[11px] font-semibold">
                                Terverifikasi
                            </span>
                        </div>
                    </div>
                    <div style="background:#ecfdf5; color:#059669;" class="rounded-xl p-2.5 shrink-0">
                        <x-heroicon-o-check-badge class="h-5 w-5" />
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Empat Pintasan Layanan Utama --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ $consultUrl }}"
               class="group rounded-2xl border border-slate-200 bg-white p-4 text-center shadow-2xs transition hover:border-indigo-300 hover:bg-indigo-50/30">
                <div class="flex items-center justify-center gap-2 text-sm font-bold text-slate-800 group-hover:text-indigo-700">
                    <x-heroicon-o-chat-bubble-left-right class="h-5 w-5 text-indigo-600" />
                    <span>Ajukan Konsultasi Baru</span>
                </div>
                <p class="mt-1.5 text-xs font-medium text-slate-500">Mulai Konsultasi</p>
            </a>

            <a href="{{ $serviceUrl }}"
               class="group rounded-2xl border border-slate-200 bg-white p-4 text-center shadow-2xs transition hover:border-amber-300 hover:bg-amber-50/30">
                <div class="flex items-center justify-center gap-2 text-sm font-bold text-slate-800 group-hover:text-amber-700">
                    <x-heroicon-o-wrench-screwdriver class="h-5 w-5 text-amber-600" />
                    <span>Buat Tiket Servis</span>
                </div>
                <p class="mt-1.5 text-xs font-medium text-slate-500">Kirim Perangkat</p>
            </a>

            <a href="{{ url('/berita') }}"
               class="group rounded-2xl border border-slate-200 bg-white p-4 text-center shadow-2xs transition hover:border-blue-300 hover:bg-blue-50/30">
                <div class="flex items-center justify-center gap-2 text-sm font-bold text-slate-800 group-hover:text-blue-700">
                    <x-heroicon-o-book-open class="h-5 w-5 text-blue-600" />
                    <span>Panduan & Tutorial</span>
                </div>
                <p class="mt-1.5 text-xs font-medium text-slate-500">Buka Tutorial</p>
            </a>

            <a href="{{ $waUrl }}" target="_blank" rel="noopener"
               class="group rounded-2xl border border-slate-200 bg-white p-4 text-center shadow-2xs transition hover:border-emerald-300 hover:bg-emerald-50/30">
                <div class="flex items-center justify-center gap-2 text-sm font-bold text-slate-800 group-hover:text-emerald-700">
                    <x-heroicon-o-chat-bubble-oval-left-ellipsis class="h-5 w-5 text-emerald-600" />
                    <span>Hubungi CS / WhatsApp</span>
                </div>
                <p class="mt-1.5 text-xs font-medium text-slate-500">Chat Support</p>
            </a>
        </div>

        {{-- 4. Tabel Aktivitas & Riwayat Layanan Terbaru --}}
        <div class="space-y-3">
            <h3 class="text-base font-bold text-slate-900">Aktivitas & Riwayat Layanan Terbaru</h3>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
                @if($recentActivities->isEmpty())
                    <div class="p-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada riwayat konsultasi atau servis</p>
                        <p class="mt-1 text-xs text-slate-500">
                            Pengajuan konsultasi IT maupun tiket servis perangkat Anda akan otomatis muncul di sini.
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
                                <tr>
                                    <th class="px-5 py-3.5">Layanan</th>
                                    <th class="px-5 py-3.5">Keterangan</th>
                                    <th class="px-5 py-3.5">Tanggal</th>
                                    <th class="px-5 py-3.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white text-xs text-slate-700">
                                @foreach($recentActivities as $item)
                                    @php
                                        $isDone = in_array(strtolower($item['status']), ['selesai', 'completed', 'diambil'], true);
                                    @endphp
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-slate-800">
                                            {{ $item['layanan'] }}
                                        </td>
                                        <td class="px-5 py-3.5 text-slate-600">
                                            {{ \Illuminate\Support\Str::limit($item['keterangan'], 85) }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-slate-500">
                                            {{ $item['tanggal'] }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5">
                                            @if($isDone)
                                                <span style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;"
                                                      class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold">
                                                    {{ $item['status'] }}
                                                </span>
                                            @else
                                                <span style="background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe;"
                                                      class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold">
                                                    {{ $item['status'] }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-widgets::widget>