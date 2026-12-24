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
        $bookmarksCount = 0;
        $recentActivities = collect();

        $roleNames = collect();
        if ($user && method_exists($user, 'getRoleNames')) {
            try {
                $roleNames = $user->getRoleNames();
            } catch (\Throwable) {
                $roleNames = collect();
            }
        }
        $hasRole = $roleNames->isNotEmpty();
        $isVerified = $hasRole || ! is_null($user?->email_verified_at);
        $roleLabel = $hasRole
            ? $roleNames->map(fn ($r) => ucwords(str_replace('_', ' ', $r)))->implode(', ')
            : 'Anggota';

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

                // 3. Jumlah Artikel Tersimpan (Bookmark) milik user
                if (\Illuminate\Support\Facades\Schema::hasTable('post_bookmarks') && \Illuminate\Support\Facades\Schema::hasColumn('post_bookmarks', 'user_id')) {
                    $bookmarksCount = \Illuminate\Support\Facades\DB::table('post_bookmarks')
                        ->where('user_id', $user->id)
                        ->count();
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

    <div style="display:flex; flex-direction:column; gap:20px;">
        {{-- 1. Hero Banner Portal Klien --}}
        <div style="background: linear-gradient(125deg, #0f172a 0%, #1e1b4b 55%, #312e81 100%); border: 1px solid #312e81; border-radius:18px; padding:24px; color:#ffffff; box-shadow:0 4px 14px rgba(15,23,42,0.08);">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:18px;">
                <div style="max-width:700px;">
                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                        <span style="display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.12); color:#e0e7ff; border:1px solid rgba(255,255,255,0.18); border-radius:999px; padding:4px 12px; font-size:11px; font-weight:700;">
                            <span style="width:7px; height:7px; border-radius:999px; background:#34d399;"></span>
                            Portal Klien &bull; {{ $company->nama_perusahaan ?? 'Alfatih Solution' }}
                        </span>
                        <span style="display:inline-flex; align-items:center; background:rgba(99,102,241,0.25); color:#c7d2fe; border-radius:999px; padding:4px 10px; font-size:11px; font-weight:600;">
                            {{ $bookmarksCount }} Artikel Tersimpan
                        </span>
                    </div>

                    <h2 style="margin-top:10px; font-size:24px; font-weight:800; line-height:1.25; color:#ffffff;">
                        Selamat Datang, {{ ucwords($user?->name ?? 'Klien') }} 👋
                    </h2>

                    <p style="margin-top:6px; font-size:13px; line-height:1.55; color:#cbd5e1;">
                        Kelola kebutuhan konsultasi IT, pantau progres servis perangkat, dan akses panduan terbaru langsung dari area anggota Anda.
                    </p>
                </div>

                <div style="display:flex; flex-wrap:wrap; align-items:center; gap:10px;">
                    <a href="{{ url('/') }}"
                       style="display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,0.12); color:#ffffff; border:1px solid rgba(255,255,255,0.2); border-radius:12px; padding:10px 16px; font-size:12px; font-weight:600; text-decoration:none;">
                        <x-heroicon-o-home style="width:16px; height:16px; color:#c7d2fe;" />
                        <span>Kembali ke Beranda</span>
                    </a>

                    <a href="{{ url('/berita') }}"
                       style="display:inline-flex; align-items:center; gap:8px; background:#6366f1; color:#ffffff; border-radius:12px; padding:10px 16px; font-size:12px; font-weight:600; text-decoration:none; box-shadow:0 2px 6px rgba(99,102,241,0.35);">
                        <x-heroicon-o-newspaper style="width:16px; height:16px;" />
                        <span>Tutorial &amp; Berita</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- 2. Tiga Kartu Ringkasan Akun --}}
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:16px;">
            {{-- Order Konsultasi Saya --}}
            <div style="background:#ffffff; border:1px solid #e2e8f0; border-top:4px solid #4f46e5; border-radius:16px; padding:20px; box-shadow:0 1px 3px rgba(15,23,42,0.06);">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px;">
                    <div>
                        <div style="font-size:12px; font-weight:600; color:#64748b;">Order Konsultasi Saya</div>
                        <div style="margin-top:6px; font-size:32px; font-weight:800; line-height:1.1; color:#0f172a;">{{ $ordersCount }}</div>
                        <div style="margin-top:6px; font-size:12px; color:#64748b;">Total pengajuan konsultasi Anda</div>
                        <div style="margin-top:12px;">
                            <span style="display:inline-flex; align-items:center; background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe; border-radius:999px; padding:3px 10px; font-size:11px; font-weight:600;">
                                {{ $activeOrdersCount > 0 ? $activeOrdersCount . ' Aktif / Diproses' : 'Tidak ada antrean aktif' }}
                            </span>
                        </div>
                    </div>
                    <div style="width:40px; height:40px; border-radius:12px; background:#eef2ff; color:#4f46e5; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <x-heroicon-o-chat-bubble-left-right style="width:20px; height:20px;" />
                    </div>
                </div>
            </div>

            {{-- Tiket Servis Saya --}}
            <div style="background:#ffffff; border:1px solid #e2e8f0; border-top:4px solid #f59e0b; border-radius:16px; padding:20px; box-shadow:0 1px 3px rgba(15,23,42,0.06);">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px;">
                    <div>
                        <div style="font-size:12px; font-weight:600; color:#64748b;">Tiket Servis Saya</div>
                        <div style="margin-top:6px; font-size:32px; font-weight:800; line-height:1.1; color:#0f172a;">{{ $ticketsCount }}</div>
                        <div style="margin-top:6px; font-size:12px; color:#64748b;">Riwayat &amp; status perangkat servis</div>
                        <div style="margin-top:12px;">
                            <span style="display:inline-flex; align-items:center; background:#fef3c7; color:#b45309; border:1px solid #fde68a; border-radius:999px; padding:3px 10px; font-size:11px; font-weight:600;">
                                {{ $activeTicketsCount > 0 ? $activeTicketsCount . ' Dalam Pengerjaan' : 'Tidak ada perangkat aktif' }}
                            </span>
                        </div>
                    </div>
                    <div style="width:40px; height:40px; border-radius:12px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <x-heroicon-o-wrench-screwdriver style="width:20px; height:20px;" />
                    </div>
                </div>
            </div>

            {{-- Status Akun --}}
            <div style="background:#ffffff; border:1px solid #e2e8f0; border-top:4px solid {{ $isVerified ? '#10b981' : '#f59e0b' }}; border-radius:16px; padding:20px; box-shadow:0 1px 3px rgba(15,23,42,0.06);">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; min-width:0;">
                    <div style="min-width:0;">
                        <div style="font-size:12px; font-weight:600; color:#64748b;">Status Akun</div>
                        <div style="margin-top:6px; font-size:20px; font-weight:800; line-height:1.25; color:#0f172a;">Aktif &bull; {{ $roleLabel }}</div>
                        <div style="margin-top:6px; font-size:12px; color:#64748b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $user?->email ?? '-' }}</div>
                        <div style="margin-top:12px;">
                            @if($hasRole)
                                <span style="display:inline-flex; align-items:center; background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; border-radius:999px; padding:3px 10px; font-size:11px; font-weight:600;">
                                    Terverifikasi
                                </span>
                            @else
                                <span style="display:inline-flex; align-items:center; background:#fef3c7; color:#b45309; border:1px solid #fde68a; border-radius:999px; padding:3px 10px; font-size:11px; font-weight:600;">
                                    Menunggu Verifikasi
                                </span>
                            @endif
                        </div>
                    </div>
                    <div style="width:40px; height:40px; border-radius:12px; background:{{ $hasRole ? '#ecfdf5' : '#fef3c7' }}; color:{{ $hasRole ? '#059669' : '#d97706' }}; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        @if($hasRole)
                            <x-heroicon-o-check-badge style="width:20px; height:20px;" />
                        @else
                            <x-heroicon-o-clock style="width:20px; height:20px;" />
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Empat Pintasan Layanan Utama --}}
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px;">
            <a href="{{ $consultUrl }}"
               style="display:flex; align-items:center; gap:12px; background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:14px 16px; text-decoration:none; box-shadow:0 1px 2px rgba(15,23,42,0.04);">
                <div style="width:42px; height:42px; border-radius:12px; background:#eef2ff; color:#4f46e5; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <x-heroicon-o-chat-bubble-left-right style="width:20px; height:20px;" />
                </div>
                <div style="min-width:0; flex:1;">
                    <div style="font-size:13px; font-weight:700; color:#0f172a; line-height:1.25;">Ajukan Konsultasi Baru</div>
                    <div style="font-size:11px; color:#64748b; margin-top:2px;">Mulai Konsultasi</div>
                </div>
                <x-heroicon-o-chevron-right style="width:16px; height:16px; color:#94a3b8; flex-shrink:0;" />
            </a>

            <a href="{{ $serviceUrl }}"
               style="display:flex; align-items:center; gap:12px; background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:14px 16px; text-decoration:none; box-shadow:0 1px 2px rgba(15,23,42,0.04);">
                <div style="width:42px; height:42px; border-radius:12px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <x-heroicon-o-wrench-screwdriver style="width:20px; height:20px;" />
                </div>
                <div style="min-width:0; flex:1;">
                    <div style="font-size:13px; font-weight:700; color:#0f172a; line-height:1.25;">Buat Tiket Servis</div>
                    <div style="font-size:11px; color:#64748b; margin-top:2px;">Kirim Perangkat</div>
                </div>
                <x-heroicon-o-chevron-right style="width:16px; height:16px; color:#94a3b8; flex-shrink:0;" />
            </a>

            <a href="{{ url('/berita') }}"
               style="display:flex; align-items:center; gap:12px; background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:14px 16px; text-decoration:none; box-shadow:0 1px 2px rgba(15,23,42,0.04);">
                <div style="width:42px; height:42px; border-radius:12px; background:#eff6ff; color:#2563eb; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <x-heroicon-o-book-open style="width:20px; height:20px;" />
                </div>
                <div style="min-width:0; flex:1;">
                    <div style="font-size:13px; font-weight:700; color:#0f172a; line-height:1.25;">Panduan &amp; Tutorial</div>
                    <div style="font-size:11px; color:#64748b; margin-top:2px;">Buka Tutorial</div>
                </div>
                <x-heroicon-o-chevron-right style="width:16px; height:16px; color:#94a3b8; flex-shrink:0;" />
            </a>

            <a href="{{ $waUrl }}" target="_blank" rel="noopener"
               style="display:flex; align-items:center; gap:12px; background:#ffffff; border:1px solid #e2e8f0; border-radius:16px; padding:14px 16px; text-decoration:none; box-shadow:0 1px 2px rgba(15,23,42,0.04);">
                <div style="width:42px; height:42px; border-radius:12px; background:#ecfdf5; color:#059669; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <x-heroicon-o-chat-bubble-oval-left-ellipsis style="width:20px; height:20px;" />
                </div>
                <div style="min-width:0; flex:1;">
                    <div style="font-size:13px; font-weight:700; color:#0f172a; line-height:1.25;">Hubungi CS / WhatsApp</div>
                    <div style="font-size:11px; color:#64748b; margin-top:2px;">Chat Support</div>
                </div>
                <x-heroicon-o-chevron-right style="width:16px; height:16px; color:#94a3b8; flex-shrink:0;" />
            </a>
        </div>

        {{-- 4. Tabel Aktivitas & Riwayat Layanan Terbaru --}}
        <div style="display:flex; flex-direction:column; gap:10px;">
            <div style="display:flex; align-items:center; justify-content:space-between;">
                <h3 style="font-size:15px; font-weight:700; color:#0f172a;">Aktivitas &amp; Riwayat Layanan Terbaru</h3>
                <a href="{{ url('/berita') }}" style="font-size:12px; font-weight:600; color:#4f46e5; text-decoration:none;">
                    Jelajahi Blog &rarr;
                </a>
            </div>

            <div style="overflow:hidden; border-radius:16px; border:1px solid #e2e8f0; background:#ffffff; box-shadow:0 1px 3px rgba(15,23,42,0.05);">
                @if($recentActivities->isEmpty())
                    <div style="padding:32px; text-align:center;">
                        <div style="width:44px; height:44px; margin:0 auto 10px; border-radius:999px; background:#f1f5f9; color:#64748b; display:flex; align-items:center; justify-content:center;">
                            <x-heroicon-o-inbox style="width:20px; height:20px;" />
                        </div>
                        <p style="font-size:14px; font-weight:600; color:#334155;">Belum ada riwayat konsultasi atau servis</p>
                        <p style="margin-top:4px; font-size:12px; color:#64748b;">
                            Pengajuan konsultasi IT maupun tiket servis perangkat Anda akan otomatis muncul di sini.
                        </p>
                        <div style="margin-top:14px; display:flex; flex-wrap:wrap; justify-content:center; gap:8px;">
                            <a href="{{ $consultUrl }}"
                               style="display:inline-flex; align-items:center; border-radius:10px; background:#4f46e5; color:#ffffff; padding:8px 14px; font-size:12px; font-weight:600; text-decoration:none;">
                                Ajukan Konsultasi
                            </a>
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                               style="display:inline-flex; align-items:center; border-radius:10px; border:1px solid #e2e8f0; background:#ffffff; color:#334155; padding:8px 14px; font-size:12px; font-weight:600; text-decoration:none;">
                                Hubungi CS
                            </a>
                        </div>
                    </div>
                @else
                    <div style="overflow-x:auto;">
                        <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
                            <thead style="background:#f8fafc; color:#64748b; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.04em;">
                                <tr>
                                    <th style="padding:12px 20px; border-bottom:1px solid #e2e8f0;">Layanan</th>
                                    <th style="padding:12px 20px; border-bottom:1px solid #e2e8f0;">Keterangan</th>
                                    <th style="padding:12px 20px; border-bottom:1px solid #e2e8f0;">Tanggal</th>
                                    <th style="padding:12px 20px; border-bottom:1px solid #e2e8f0;">Status</th>
                                </tr>
                            </thead>
                            <tbody style="color:#334155; font-size:12px;">
                                @foreach($recentActivities as $item)
                                    @php
                                        $isDone = in_array(strtolower($item['status']), ['selesai', 'completed', 'diambil'], true);
                                    @endphp
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:14px 20px; font-weight:600; color:#0f172a; white-space:nowrap;">
                                            {{ $item['layanan'] }}
                                        </td>
                                        <td style="padding:14px 20px; color:#475569;">
                                            {{ \Illuminate\Support\Str::limit($item['keterangan'], 85) }}
                                        </td>
                                        <td style="padding:14px 20px; color:#64748b; white-space:nowrap;">
                                            {{ $item['tanggal'] }}
                                        </td>
                                        <td style="padding:14px 20px; white-space:nowrap;">
                                            @if($isDone)
                                                <span style="display:inline-flex; align-items:center; background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; border-radius:999px; padding:2px 10px; font-size:11px; font-weight:600;">
                                                    {{ $item['status'] }}
                                                </span>
                                            @else
                                                <span style="display:inline-flex; align-items:center; background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe; border-radius:999px; padding:2px 10px; font-size:11px; font-weight:600;">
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