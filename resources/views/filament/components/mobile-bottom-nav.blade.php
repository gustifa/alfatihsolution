@if(auth()->check() && ! request()->routeIs('*.create', '*.edit'))
    <style>
        .afs-mobile-bottom-nav {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 30;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-top: 1px solid #e2e8f0;
            box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.08);
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }

        @media (min-width: 1024px) {
            .afs-mobile-bottom-nav {
                display: none !important;
            }
        }

        .afs-mobile-bottom-nav__grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            align-items: end;
            max-width: 28rem;
            margin: 0 auto;
            padding: 6px 4px 8px;
        }

        .afs-mobile-bottom-nav__item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            padding: 4px 2px;
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            line-height: 1.15;
            transition: color 0.15s ease;
        }

        .afs-mobile-bottom-nav__item.is-active {
            color: #4f46e5;
            font-weight: 700;
        }

        .afs-mobile-bottom-nav__icon {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }

        .afs-mobile-bottom-nav__center {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin-top: -22px;
            text-decoration: none;
        }

        .afs-mobile-bottom-nav__fab {
            width: 46px;
            height: 46px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #4f46e5, #2563eb);
            color: #ffffff;
            border: 4px solid #ffffff;
            box-shadow: 0 8px 18px rgba(79, 70, 229, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .afs-mobile-bottom-nav__center-label {
            font-size: 10px;
            font-weight: 700;
            color: #4338ca;
            margin-top: 2px;
            line-height: 1.15;
        }
    </style>

    <script>
        document.body.classList.add('has-afs-bottom-nav');
    </script>

    <nav aria-label="Navigasi Cepat Mobile" class="afs-mobile-bottom-nav">
        <div class="afs-mobile-bottom-nav__grid">

            {{-- 1. Beranda --}}
            <a href="{{ route('filament.admin.pages.dashboard') }}"
               class="afs-mobile-bottom-nav__item {{ request()->routeIs('filament.admin.pages.dashboard') ? 'is-active' : '' }}">
                <x-heroicon-o-home class="afs-mobile-bottom-nav__icon" />
                <span>Beranda</span>
            </a>

            @if($isAdmin)
                {{-- 2. Pesanan --}}
                <a href="{{ \App\Filament\Resources\ConsultationOrderResource::getUrl('index') }}"
                   class="afs-mobile-bottom-nav__item {{ request()->routeIs('filament.admin.resources.consultation-orders.*') ? 'is-active' : '' }}">
                    <x-heroicon-o-briefcase class="afs-mobile-bottom-nav__icon" />
                    <span>Pesanan</span>
                </a>

                {{-- 3. Tombol Tengah: Tulis Artikel --}}
                <a href="{{ \App\Filament\Resources\PostResource::getUrl('create') }}"
                   title="Tulis Artikel Baru"
                   class="afs-mobile-bottom-nav__center">
                    <span class="afs-mobile-bottom-nav__fab">
                        <x-heroicon-o-plus style="width:22px; height:22px; stroke-width:2.5;" />
                    </span>
                    <span class="afs-mobile-bottom-nav__center-label">Tulis</span>
                </a>

                {{-- 4. Artikel --}}
                <a href="{{ \App\Filament\Resources\PostResource::getUrl('index') }}"
                   class="afs-mobile-bottom-nav__item {{ request()->routeIs('filament.admin.resources.posts.*') ? 'is-active' : '' }}">
                    <x-heroicon-o-newspaper class="afs-mobile-bottom-nav__icon" />
                    <span>Artikel</span>
                </a>

                {{-- 5. Tiket Servis --}}
                <a href="{{ \App\Filament\Resources\ServiceTicketResource::getUrl('index') }}"
                   class="afs-mobile-bottom-nav__item {{ request()->routeIs('filament.admin.resources.service-tickets.*') ? 'is-active' : '' }}">
                    <x-heroicon-o-wrench-screwdriver class="afs-mobile-bottom-nav__icon" />
                    <span>Tiket</span>
                </a>
            @else
                {{-- Menu untuk Portal Klien --}}
                <a href="{{ \App\Filament\Resources\ConsultationOrderResource::getUrl('index') }}"
                   class="afs-mobile-bottom-nav__item {{ request()->routeIs('filament.admin.resources.consultation-orders.*') ? 'is-active' : '' }}">
                    <x-heroicon-o-clipboard-document-list class="afs-mobile-bottom-nav__icon" />
                    <span>Layanan</span>
                </a>

                <a href="{{ \App\Filament\Resources\ConsultationOrderResource::getUrl('create') }}"
                   title="Ajukan Konsultasi"
                   class="afs-mobile-bottom-nav__center">
                    <span class="afs-mobile-bottom-nav__fab">
                        <x-heroicon-o-plus style="width:22px; height:22px; stroke-width:2.5;" />
                    </span>
                    <span class="afs-mobile-bottom-nav__center-label">Ajukan</span>
                </a>

                <a href="{{ \App\Filament\Resources\ServiceTicketResource::getUrl('index') }}"
                   class="afs-mobile-bottom-nav__item {{ request()->routeIs('filament.admin.resources.service-tickets.*') ? 'is-active' : '' }}">
                    <x-heroicon-o-ticket class="afs-mobile-bottom-nav__icon" />
                    <span>Tiket</span>
                </a>

                <a href="{{ url('/') }}" target="_blank"
                   class="afs-mobile-bottom-nav__item">
                    <x-heroicon-o-globe-alt class="afs-mobile-bottom-nav__icon" />
                    <span>Website</span>
                </a>
            @endif

        </div>
    </nav>
@endif