<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ServerTools;
use App\Filament\Pages\SystemLogs;
use App\Filament\Resources\AiSettingResource;
use App\Filament\Resources\CommentResource;
use App\Filament\Resources\CompanyProfileResource;
use App\Filament\Resources\ConsultationOrderResource;
use App\Filament\Resources\PortfolioResource;
use App\Filament\Resources\PostResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ServiceResource;
use App\Filament\Resources\ServiceTicketResource;
use App\Filament\Resources\TestimonialResource;
use App\Filament\Resources\UserResource;
use App\Filament\Widgets\AdminStatsOverview;
use App\Filament\Widgets\ClientWelcomeWidget;
use App\Filament\Widgets\EngagementStatsOverview;
use App\Filament\Widgets\TopEngagedPostsTable;
use App\Filament\Widgets\WelcomeBannerWidget;
use App\Models\CompanyProfile;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Resources\RoleResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Spatie\Permission\Models\Role;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->navigationGroups([
                NavigationGroup::make('Layanan & Klien')
                    ->icon('heroicon-o-briefcase'),

                NavigationGroup::make('Konten & Etalase Web')
                    ->icon('heroicon-o-globe-alt'),

                NavigationGroup::make('Pengguna & Hak Akses')
                    ->icon('heroicon-o-shield-check')
                    ->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('Roles')
                    ->icon('heroicon-o-shield-check')
                    ->group('Pengguna & Hak Akses')
                    ->sort(2)
                    ->badge(fn (): ?string => (string) Role::count())
                    ->url(fn (): string => RoleResource::getUrl('index'))
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.shield.roles.*'))
                    ->visible(fn (): bool => RoleResource::canViewAny()),
            ])
            ->login(\App\Filament\Pages\Auth\AdminLogin::class)
            ->brandName(fn () => CompanyProfile::first()?->nama_perusahaan ?? 'Al-Fatih Solution')
            ->brandLogo(fn () => view('filament.components.brand-logo'))
            ->favicon(function () {
                $fav = CompanyProfile::first()?->favicon ?? CompanyProfile::first()?->logo ?? null;

                return $fav ? asset('storage/' . $fav) : asset('favicon.ico');
            })
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
            ])
            ->font('Plus Jakarta Sans')
            ->maxContentWidth(MaxWidth::Full)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16.5rem')
            ->darkMode(false)
            ->resources([
                ConsultationOrderResource::class,
                ServiceTicketResource::class,
                TestimonialResource::class,
                CompanyProfileResource::class,
                ServiceResource::class,
                PortfolioResource::class,
                ProductResource::class,
                PostResource::class,
                CommentResource::class,
                AiSettingResource::class,
                UserResource::class,
            ])
            ->pages([
                Dashboard::class,
                SystemLogs::class,
                ServerTools::class,
            ])
            ->widgets([
                WelcomeBannerWidget::class,
                AdminStatsOverview::class,
                EngagementStatsOverview::class,
                TopEngagedPostsTable::class,
                ClientWelcomeWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            // 0. Topbar Kiri/Tengah (Desktop): Badge Peran/Versi & Identitas Perusahaan
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                function (): string {
                    $isAdmin = $this->isAdminUser();

                    return Blade::render('
                        <div class="hidden lg:flex items-center gap-3 min-w-0">
                            @if($isAdmin)
                                <span style="background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe;"
                                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold whitespace-nowrap shrink-0">
                                    <span style="background:#4f46e5;" class="w-1.5 h-1.5 rounded-full"></span>
                                    AFS v2.0 • Production
                                </span>
                            @else
                                <span style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;"
                                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold whitespace-nowrap shrink-0">
                                    <span style="background:#10b981;" class="w-1.5 h-1.5 rounded-full"></span>
                                    Portal Klien
                                </span>
                            @endif

                            <div class="text-left leading-tight border-l border-slate-200 pl-3 min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate">
                                    {{ $company?->nama_perusahaan ?? "Alfatih Solution" }}
                                </div>
                                <div class="text-[10px] text-slate-500 truncate">
                                    {{ $isAdmin ? ($company?->slogan ?? "Software House & IT Solution") : "Area Anggota & Layanan" }}
                                </div>
                            </div>
                        </div>
                    ', [
                        'company' => CompanyProfile::first(),
                        'isAdmin' => $isAdmin,
                    ]);
                }
            )
            // 1. Topbar Kanan: Adaptif di Mobile + Tombol Cepat Web & Blog di Semua Ukuran
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                function (): string {
                    $isAdmin = $this->isAdminUser();

                    return Blade::render('
                        <div class="afs-topbar-meta flex items-center gap-1.5 mr-1 shrink-0">
                            {{-- Badge ringkas hanya di tablet/mobile cukup lebar --}}
                            <div class="hidden sm:flex lg:hidden items-center">
                                @if($isAdmin)
                                    <span style="background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe;"
                                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap">
                                        <span style="background:#4f46e5;" class="w-1.5 h-1.5 rounded-full"></span>
                                        AFS v2.0
                                    </span>
                                @else
                                    <span style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;"
                                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap">
                                        <span style="background:#10b981;" class="w-1.5 h-1.5 rounded-full"></span>
                                        Klien
                                    </span>
                                @endif
                            </div>

                            {{-- Tombol Cepat: selalu tampil & menyesuaikan ruang --}}
                            <div class="afs-topbar-actions inline-flex items-center gap-1.5 lg:border-l lg:border-slate-200 lg:pl-3">
                                <a href="{{ url("/") }}" target="_blank" title="Lihat Website"
                                   style="display:inline-flex; align-items:center; gap:4px; padding:5px 8px; border-radius:8px; font-size:11px; font-weight:600; color:#334155; background:#ffffff; border:1px solid #cbd5e1; white-space:nowrap; text-decoration:none;">
                                    <x-heroicon-o-globe-alt style="width:14px; height:14px; color:#4f46e5; flex-shrink:0;" />
                                    <span class="afs-topbar-web-label">Web</span>
                                </a>
                                <a href="{{ url("/berita") }}" target="_blank" title="Blog Publik"
                                   style="display:inline-flex; align-items:center; gap:4px; padding:5px 8px; border-radius:8px; font-size:11px; font-weight:600; color:#334155; background:#ffffff; border:1px solid #cbd5e1; white-space:nowrap; text-decoration:none;">
                                    <x-heroicon-o-newspaper style="width:14px; height:14px; color:#2563eb; flex-shrink:0;" />
                                    <span class="afs-topbar-blog-label">Blog</span>
                                </a>
                            </div>
                        </div>
                    ', [
                        'isAdmin' => $isAdmin,
                    ]);
                }
            )
            // 2. Footer Sidebar: Otomatis Menyesuaikan saat Sidebar Terbuka maupun Terlipat (Collapsed)
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): string => Blade::render('
                    @if(auth()->check())
                        <div x-data class="px-3 pb-3 pt-2 border-t border-slate-100">
                            <div x-show="$store.sidebar.isOpen"
                                 style="background:#f8fafc; border:1px solid #e2e8f0;"
                                 class="px-2.5 py-2 rounded-xl flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0 flex-1">
                                    <div style="background:#0f172a;"
                                         class="w-8 h-8 rounded-full text-white font-bold text-[11px] flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0 flex-1 leading-tight">
                                        <p class="text-xs font-bold text-slate-800 truncate">
                                            {{ ucwords(auth()->user()->name) }}
                                        </p>
                                        <p class="text-[10px] text-slate-500 truncate">
                                            {{ auth()->user()->email }}
                                        </p>
                                    </div>
                                </div>
                                <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="shrink-0">
                                    @csrf
                                    <button type="submit" title="Keluar"
                                            class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer">
                                        <x-heroicon-o-arrow-right-on-rectangle class="w-4 h-4" />
                                    </button>
                                </form>
                            </div>

                            <div x-show="!$store.sidebar.isOpen" x-cloak class="flex justify-center">
                                <div title="{{ ucwords(auth()->user()->name) }}"
                                     style="background:#0f172a;"
                                     class="w-9 h-9 rounded-full text-white font-bold text-xs flex items-center justify-center">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                                </div>
                            </div>
                        </div>
                    @endif
                ')
            )
            // 3. CSS Kustom Langsung di Provider (Aman dari 404 / Beda Document Root)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function (): string {
                    $css = <<<'CSS'
                        .fi-sidebar-nav {
                            padding-top: 0.45rem !important;
                            padding-bottom: 0.45rem !important;
                        }

                        .fi-sidebar-nav-groups,
                        .fi-sidebar-nav > ul {
                            gap: 0.35rem !important;
                        }

                        .fi-sidebar-group {
                            gap: 0.1rem !important;
                        }

                        .fi-sidebar-group-btn {
                            padding: 0.35rem 0.5rem !important;
                        }

                        .fi-sidebar-group-items {
                            gap: 0.05rem !important;
                            margin-top: 0.05rem !important;
                        }

                        .fi-sidebar-item > a {
                            padding: 0.35rem 0.65rem !important;
                            line-height: 1.25 !important;
                        }

                        .afs-form-actions {
                            display: block !important;
                            width: 100% !important;
                        }

                        .afs-form-actions .fi-ac {
                            display: flex !important;
                            flex-wrap: wrap !important;
                            gap: 0.5rem !important;
                            align-items: center !important;
                            width: 100% !important;
                        }

                        @media (max-width: 640px) {
                            .afs-form-actions .fi-ac {
                                display: grid !important;
                                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                                gap: 0.45rem !important;
                                width: 100% !important;
                            }

                            .afs-form-actions .fi-ac > * {
                                width: 100% !important;
                                min-width: 0 !important;
                            }

                            .afs-form-actions .fi-btn {
                                width: 100% !important;
                                max-width: 100% !important;
                                min-width: 0 !important;
                                justify-content: center !important;
                                gap: 0.3rem !important;
                                padding: 0.45rem 0.4rem !important;
                                font-size: 0.7rem !important;
                                line-height: 1.2 !important;
                            }

                            .afs-form-actions .fi-btn-icon {
                                width: 0.9rem !important;
                                height: 0.9rem !important;
                                flex-shrink: 0 !important;
                            }

                            .afs-form-actions .fi-btn-label {
                                overflow: hidden !important;
                                text-overflow: ellipsis !important;
                                white-space: nowrap !important;
                            }
                        }

                        @media (min-width: 1024px) {
                            .fi-topbar > div {
                                gap: 12px !important;
                            }

                            .fi-topbar .fi-global-search-ctn {
                                flex: 1 1 auto !important;
                                display: flex !important;
                                align-items: center !important;
                                gap: 12px !important;
                                min-width: 0 !important;
                            }

                            .afs-topbar-meta {
                                flex: 0 0 auto !important;
                                overflow: visible !important;
                                margin-right: 4px !important;
                            }

                            .afs-topbar-actions {
                                gap: 8px !important;
                            }

                            .afs-topbar-actions a {
                                padding: 6px 11px !important;
                                font-size: 12px !important;
                            }

                            .fi-user-menu {
                                flex-shrink: 0 !important;
                            }
                        }

                        @media (max-width: 1023px) {
                            .fi-topbar > div {
                                flex-wrap: nowrap !important;
                                align-items: center !important;
                                gap: 6px !important;
                            }

                            .fi-topbar > div > div:last-child {
                                margin-left: auto !important;
                                display: flex !important;
                                align-items: center !important;
                                gap: 6px !important;
                                max-width: none !important;
                                overflow: visible !important;
                            }

                            .afs-topbar-meta {
                                max-width: none !important;
                                overflow: visible !important;
                            }

                            .fi-user-menu {
                                flex-shrink: 0 !important;
                            }

                            /* Ruang bawah agar tabel/pagination tidak tertutup bottom nav mobile */
                            body.has-afs-bottom-nav .fi-main {
                                padding-bottom: 5.25rem !important;
                            }

                            body.has-afs-bottom-nav .fi-no {
                                bottom: 4.75rem !important;
                            }
                        }

                        @media (max-width: 380px) {
                            .afs-topbar-actions a {
                                padding: 4px 6px !important;
                                font-size: 10px !important;
                            }
                        }

                        @media (max-width: 640px) {
                            .fi-ta-content {
                                overflow-x: auto !important;
                                -webkit-overflow-scrolling: touch;
                            }

                            .fi-ta-header-cell,
                            .fi-ta-cell {
                                padding-left: 0.5rem !important;
                                padding-right: 0.5rem !important;
                            }

                            .fi-ta-image-cell img {
                                width: 2.5rem !important;
                                height: 2.5rem !important;
                                max-width: none !important;
                            }

                            .fi-ta-cell:last-child .fi-badge {
                                white-space: nowrap !important;
                            }
                        }
                    CSS;

                    $externalPath = public_path('css/filament-admin.css');
                    if (is_file($externalPath)) {
                        $loaded = file_get_contents($externalPath);
                        if ($loaded !== false && trim($loaded) !== '') {
                            $css .= "\n" . $loaded;
                        }
                    }

                    return '<style id="alfatih-filament-admin-css">' . $css . '</style>';
                }
            )
            // 4. Mobile Bottom Navigation Bar (Di-include dari Blade View Terpisah)
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.components.mobile-bottom-nav', [
                    'isAdmin' => $this->isAdminUser(),
                ])->render()
            )
            // 5. SweetAlert2 Global Listener
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Blade::render('
                    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
                    <script>
                        document.addEventListener("DOMContentLoaded", () => {
                            window.addEventListener("swal", (event) => {
                                const data = event.detail[0] || event.detail;
                                Swal.fire({
                                    icon: data.icon || "info",
                                    title: data.title || "Pemberitahuan",
                                    text: data.text || "",
                                    timer: data.timer || null,
                                    showConfirmButton: data.showConfirmButton ?? true,
                                    confirmButtonColor: "#2563eb",
                                });
                            });
                        });
                    </script>
                ')
            );
    }

    private function isAdminUser(): bool
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'hasAnyRole')) {
            return false;
        }

        try {
            return $user->hasAnyRole(['super_admin', 'admin']);
        } catch (\Throwable) {
            return false;
        }
    }
}