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
            // 1. Topbar Atas: Semua Elemen Tampil di Desktop & Mobile (Avatar Tetap di Kanan)
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                function (): string {
                    $isAdmin = $this->isAdminUser();

                    return Blade::render('
                        <div class="afs-topbar-meta"
                             style="display:flex; align-items:center; gap:6px; margin-right:4px; flex-wrap:nowrap; justify-content:flex-end; max-width:100%;">
                            @if($isAdmin)
                                <span class="afs-topbar-badge"
                                      style="background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe; display:inline-flex; align-items:center; gap:5px; padding:3px 8px; border-radius:9999px; font-size:10px; font-weight:700; white-space:nowrap; flex-shrink:0;">
                                    <span style="background:#4f46e5; width:6px; height:6px; border-radius:9999px;"></span>
                                    AFS v2.0 • Prod
                                </span>
                            @else
                                <span class="afs-topbar-badge"
                                      style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; display:inline-flex; align-items:center; gap:5px; padding:3px 8px; border-radius:9999px; font-size:10px; font-weight:700; white-space:nowrap; flex-shrink:0;">
                                    <span style="background:#10b981; width:6px; height:6px; border-radius:9999px;"></span>
                                    Portal Klien
                                </span>
                            @endif

                            <div class="afs-topbar-company"
                                 style="text-align:left; line-height:1.15; border-left:1px solid #e2e8f0; padding-left:8px; flex-shrink:0;">
                                <div class="afs-topbar-company-name"
                                     style="font-size:11px; font-weight:700; color:#0f172a; white-space:nowrap;">
                                    {{ $company?->nama_perusahaan ?? "Al-Fatih Solution" }}
                                </div>
                                <div class="afs-topbar-company-slogan"
                                     style="font-size:9px; color:#64748b; white-space:nowrap;">
                                    {{ $isAdmin ? ($company?->slogan ?? "Software House & IT Solution") : "Area Anggota & Layanan" }}
                                </div>
                            </div>

                            <div class="afs-topbar-actions"
                                 style="display:inline-flex; align-items:center; gap:4px; border-left:1px solid #e2e8f0; padding-left:6px; flex-shrink:0;">
                                <a href="{{ url("/") }}" target="_blank" title="Lihat Website"
                                   style="display:inline-flex; align-items:center; gap:4px; padding:4px 7px; border-radius:7px; font-size:10px; font-weight:600; color:#334155; background:#ffffff; border:1px solid #cbd5e1; white-space:nowrap; text-decoration:none;">
                                    <x-heroicon-o-globe-alt style="width:13px; height:13px; color:#4f46e5; flex-shrink:0;" />
                                    <span>Web</span>
                                </a>
                                <a href="{{ url("/berita") }}" target="_blank" title="Blog Publik"
                                   style="display:inline-flex; align-items:center; gap:4px; padding:4px 7px; border-radius:7px; font-size:10px; font-weight:600; color:#334155; background:#ffffff; border:1px solid #cbd5e1; white-space:nowrap; text-decoration:none;">
                                    <x-heroicon-o-newspaper style="width:13px; height:13px; color:#2563eb; flex-shrink:0;" />
                                    <span>Blog</span>
                                </a>
                            </div>
                        </div>
                    ', [
                        'company' => CompanyProfile::first(),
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

                        @media (max-width: 1023px) {
                            .fi-topbar > div {
                                flex-wrap: nowrap !important;
                                align-items: center !important;
                                gap: 6px !important;
                                height: auto !important;
                                min-height: 4rem !important;
                                padding-top: 6px !important;
                                padding-bottom: 6px !important;
                            }

                            /* Tombol hamburger tetap di paling kiri */
                            .fi-topbar > div > button:first-child,
                            .fi-topbar .fi-topbar-open-collapse-sidebar-btn {
                                order: 1 !important;
                                flex-shrink: 0 !important;
                            }

                            /* Area kanan (meta + avatar) didorong ke kanan, tidak menekan avatar */
                            .fi-topbar > div > div:last-child {
                                order: 2 !important;
                                margin-left: auto !important;
                                display: flex !important;
                                align-items: center !important;
                                justify-content: flex-end !important;
                                min-width: 0 !important;
                                max-width: calc(100% - 3.25rem) !important;
                                overflow: visible !important;
                            }

                            .afs-topbar-meta {
                                min-width: 0 !important;
                                flex: 1 1 auto !important;
                                overflow-x: auto !important;
                                -webkit-overflow-scrolling: touch;
                                scrollbar-width: none;
                                padding-bottom: 2px !important;
                            }

                            .afs-topbar-meta::-webkit-scrollbar {
                                display: none;
                            }

                            .fi-user-menu {
                                order: 3 !important;
                                flex-shrink: 0 !important;
                                margin-left: 6px !important;
                            }
                        }

                        @media (max-width: 480px) {
                            .fi-topbar > div > div:last-child {
                                max-width: calc(100% - 2.75rem) !important;
                            }

                            .afs-topbar-meta {
                                max-width: 190px !important;
                            }

                            .afs-topbar-badge {
                                padding: 2px 6px !important;
                                font-size: 9px !important;
                            }

                            .afs-topbar-company {
                                padding-left: 6px !important;
                            }

                            .afs-topbar-company-name {
                                font-size: 10px !important;
                            }

                            .afs-topbar-company-slogan {
                                font-size: 8.5px !important;
                            }

                            .afs-topbar-actions a {
                                padding: 3px 6px !important;
                                font-size: 9.5px !important;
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
            // 4. SweetAlert2 Global Listener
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