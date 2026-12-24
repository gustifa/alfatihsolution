<?php

namespace App\Filament\Widgets;

use App\Models\Post;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStatsOverview extends BaseWidget
{
    protected static ?int $sort = -5; // Tampil tepat di bawah WelcomeBannerWidget

    protected function getStats(): array
    {
        $totalPosts = class_exists(Post::class) ? Post::where('status', 'published')->count() : 0;
        $draftPosts = class_exists(Post::class) ? Post::where('status', 'draft')->count() : 0;

        $totalOrders = class_exists(\App\Models\ConsultationOrder::class)
            ? \App\Models\ConsultationOrder::count()
            : 0;

        $activeTickets = class_exists(\App\Models\ServiceTicket::class)
            ? \App\Models\ServiceTicket::whereNotIn('status_servis', ['selesai', 'diambil', 'completed'])->count()
            : 0;

        $totalProducts = class_exists(\App\Models\Product::class)
            ? \App\Models\Product::count()
            : 0;

        return [
            Stat::make('Artikel Terpublikasi', $totalPosts)
                ->description($draftPosts . ' artikel masih berstatus draft')
                ->descriptionIcon('heroicon-m-document-text')
                ->chart([2, 4, 3, 6, 5, 8, max(1, $totalPosts)])
                ->color('indigo'),

            Stat::make('Order Konsultasi', $totalOrders)
                ->description('Permintaan proyek & jasa IT')
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->chart([1, 2, 1, 3, 4, 3, max(1, $totalOrders)])
                ->color('info'),

            Stat::make('Tiket Servis Aktif', $activeTickets)
                ->description('Perangkat dalam pengerjaan')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->chart([3, 2, 4, 2, 3, 1, max(1, $activeTickets)])
                ->color('warning'),

            Stat::make('Produk & Modul Ajar', $totalProducts)
                ->description('Item aktif di katalog publik')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->chart([1, 2, 3, 4, 5, 6, max(1, $totalProducts)])
                ->color('success'),
        ];
    }

    public static function canView(): bool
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