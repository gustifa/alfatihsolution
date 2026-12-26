<x-filament-widgets::widget>
    <style>
        @keyframes afsPulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.65); opacity: 0.35; }
        }
        .afs-hero-banner {
            background: linear-gradient(125deg, #0f172a 0%, #1e1b4b 52%, #1d4ed8 100%);
            box-shadow: 0 14px 30px -10px rgba(30, 27, 75, 0.35);
            border: 1px solid rgba(129, 140, 248, 0.25);
            border-radius: 16px;
            padding: 18px 22px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            transition: all 0.2s ease;
        }
        .afs-hero-layout {
            position: relative;
            z-index: 10;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        @media (min-width: 1024px) {
            .afs-hero-layout {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                gap: 24px;
            }
        }
        .afs-hero-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            padding-top: 4px;
        }
        @media (min-width: 640px) {
            .afs-hero-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
            }
        }
        .afs-hero-glass {
            background: rgba(15, 23, 42, 0.48);
            border: 1px solid rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 14px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 10px;
            flex-shrink: 0;
        }
        @media (min-width: 1024px) {
            .afs-hero-glass {
                min-width: 275px;
            }
        }
        .afs-eye-toggle {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            color: #e2e8f0;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .afs-eye-toggle:hover {
            background: rgba(255, 255, 255, 0.22);
        }
    </style>

    <div x-data="{
            hidden: localStorage.getItem('afs_hero_banner_hidden') === '1',
            toggle() {
                this.hidden = !this.hidden;
                localStorage.setItem('afs_hero_banner_hidden', this.hidden ? '1' : '0');
            }
         }"
         class="afs-hero-banner"
         :style="hidden ? 'padding: 11px 18px;' : ''">

        {{-- Ambient Glow --}}
        <div style="background: radial-gradient(circle, rgba(99,102,241,0.35) 0%, transparent 70%); position:absolute; top:-80px; right:-60px; width:280px; height:280px; border-radius:9999px; pointer-events:none;"></div>

        {{-- TAMPILAN RINGKAS SAAT DISEMBUNYIKAN (MATA TERTUTUP) --}}
        <div x-show="hidden" x-cloak
             style="position:relative; z-index:10; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:10px; min-width:0;">
                <span style="width:8px; height:8px; border-radius:9999px; background:#10b981; flex-shrink:0;"></span>
                <span style="font-size:13px; font-weight:700; color:#ffffff;">
                    Halo, {{ ucwords(auth()->user()->name ?? 'Admin') }} 👋
                </span>
                <span style="font-size:11px; color:#cbd5e1;" class="hidden sm:inline">
                    • {{ \App\Models\CompanyProfile::first()?->nama_perusahaan ?? 'Alfatih Solution' }} (Sistem Online)
                </span>
            </div>

            <button type="button" @click="toggle()" title="Tampilkan Banner Lengkap" class="afs-eye-toggle">
                <x-heroicon-o-eye style="width:14px; height:14px; color:#a5b4fc;" />
                <span>Tampilkan Banner</span>
            </button>
        </div>

        {{-- TAMPILAN LENGKAP SAAT TERBUKA (MATA TERBUKA) --}}
        <div x-show="!hidden" class="afs-hero-layout">
            {{-- Kiri: Identitas, Sapaan & Tombol Aksi Cepat --}}
            <div style="max-width: 42rem;">
                <div style="display:flex; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
                    <div style="display:inline-flex; align-items:center; gap:7px; padding:4px 12px; border-radius:9999px; font-size:11px; font-weight:600; background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.16);">
                        <span style="width:6px; height:6px; border-radius:9999px; background:#a5b4fc; display:inline-block;"></span>
                        <span>{{ \App\Models\CompanyProfile::first()?->nama_perusahaan ?? 'Alfatih Solution' }}</span>
                        <span style="opacity:0.45;">•</span>
                        <span style="color:#c7d2fe;">Panel Kendali Admin & Konten SEO</span>
                    </div>

                    {{-- Tombol Mata untuk Sembunyikan Banner --}}
                    <button type="button" @click="toggle()" title="Sembunyikan Banner" class="afs-eye-toggle">
                        <x-heroicon-o-eye-slash style="width:14px; height:14px; color:#cbd5e1;" />
                        <span>Sembunyikan</span>
                    </button>
                </div>

                <h2 style="font-size:21px; font-weight:800; letter-spacing:-0.02em; color:#ffffff; margin:0; line-height:1.25;">
                    Selamat Datang, {{ ucwords(auth()->user()->name ?? 'Admin') }} 👋
                </h2>
                <p style="font-size:13px; color:#cbd5e1; margin:5px 0 12px; line-height:1.5;">
                    Kelola artikel tutorial AdSense, pesanan konsultasi klien, tracking servis, dan katalog produk IT dalam satu dasbor terpadu.
                </p>

                <div class="afs-hero-actions">
                    <a href="{{ \App\Filament\Resources\PostResource::getUrl('create') }}"
                       style="background:#ffffff; color:#1e1b4b; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 13px; border-radius:10px; font-size:12px; font-weight:700; text-decoration:none; box-shadow:0 2px 6px rgba(0,0,0,0.12);">
                        <x-heroicon-o-pencil-square style="width:15px; height:15px; color:#4f46e5; flex-shrink:0;" />
                        <span>Tulis Artikel Baru</span>
                    </a>

                    <a href="{{ \App\Filament\Resources\ConsultationOrderResource::getUrl('index') }}"
                       style="background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); color:#ffffff; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 13px; border-radius:10px; font-size:12px; font-weight:600; text-decoration:none;">
                        <x-heroicon-o-chat-bubble-left-right style="width:15px; height:15px; color:#7dd3fc; flex-shrink:0;" />
                        <span>Order Konsultasi</span>
                    </a>

                    <a href="{{ \App\Filament\Resources\ServiceTicketResource::getUrl('index') }}"
                       style="background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); color:#ffffff; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 13px; border-radius:10px; font-size:12px; font-weight:600; text-decoration:none;">
                        <x-heroicon-o-wrench-screwdriver style="width:15px; height:15px; color:#fcd34d; flex-shrink:0;" />
                        <span>Tiket Servis IT</span>
                    </a>

                    <a href="{{ \App\Filament\Resources\CompanyProfileResource::getUrl('index') }}"
                       style="background:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.2); color:#ffffff; display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 13px; border-radius:10px; font-size:12px; font-weight:600; text-decoration:none;">
                        <x-heroicon-o-building-office-2 style="width:15px; height:15px; color:#6ee7b7; flex-shrink:0;" />
                        <span>Profil & Logo Web</span>
                    </a>
                </div>
            </div>

            {{-- Kanan: Kartu Status & Jam Bahasa Indonesia Real-time --}}
            <div x-data="{
                    now: new Date(),
                    init() { setInterval(() => this.now = new Date(), 1000); },
                    get dateStr() {
                        return this.now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                    },
                    get timeStr() {
                        return this.now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }).replace(/\./g, ':') + ' WIB';
                    }
                 }"
                 class="afs-hero-glass">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; font-size:11px; color:#cbd5e1; border-bottom:1px solid rgba(255,255,255,0.12); padding-bottom:9px;">
                    <span x-text="dateStr">{{ \Carbon\Carbon::now(config('app.timezone'))->locale('id')->translatedFormat('l, d F Y') }}</span>
                    <span x-text="timeStr" style="font-family:monospace; font-weight:700; color:#c7d2fe;"></span>
                </div>

                <div style="display:flex; align-items:center; gap:10px;">
                    <span style="position:relative; width:10px; height:10px; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <span style="position:absolute; inset:0; border-radius:9999px; background:#34d399; animation: afsPulseDot 1.8s infinite;"></span>
                        <span style="position:relative; width:8px; height:8px; border-radius:9999px; background:#10b981;"></span>
                    </span>
                    <div>
                        <div style="font-size:12px; font-weight:700; color:#ffffff; line-height:1.25;">Sistem Online • Siap Melayani</div>
                        <div style="font-size:11px; color:#cbd5e1; margin-top:2px;">Server & AI Generator Aktif</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>