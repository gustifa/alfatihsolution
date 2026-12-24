<?php

namespace App\Filament\Widgets;

use App\Models\Comment;
use App\Models\Post;
use App\Models\PostBookmark;
use App\Models\PostLike;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Schema;

class EngagementStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $totalViews = Schema::hasColumn('posts', 'views_count')
            ? (int) Post::where('status', 'published')->sum('views_count')
            : 0;

        $totalLikes = Schema::hasTable('post_likes') ? PostLike::count() : 0;
        $totalBookmarks = Schema::hasTable('post_bookmarks') ? PostBookmark::count() : 0;
        $pendingComments = Schema::hasTable('comments')
            ? Comment::where('status', 'pending')->count()
            : 0;

        $engagementRate = $totalViews > 0
            ? round((($totalLikes + $totalBookmarks) / $totalViews) * 100, 1)
            : 0;

        return [
            Stat::make('Total Views Artikel', number_format($totalViews, 0, ',', '.'))
                ->description('Akumulasi pembaca artikel terpublikasi'),

            Stat::make('Total Suka', number_format($totalLikes, 0, ',', '.'))
                ->description('Interaksi like pengguna'),

            Stat::make('Artikel Tersimpan', number_format($totalBookmarks, 0, ',', '.'))
                ->description('Bookmark per akun pembaca'),

            Stat::make('Komentar Pending', number_format($pendingComments, 0, ',', '.'))
                ->description("Rasio engagement: {$engagementRate}%"),
        ];
    }
}