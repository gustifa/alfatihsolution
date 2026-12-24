<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AdminStatsOverview;
use App\Filament\Widgets\ClientWelcomeWidget;
use App\Filament\Widgets\WelcomeBannerWidget;
use App\Filament\Widgets\EngagementStatsOverview;
use App\Filament\Widgets\TopEngagedPostsTable;
use App\Filament\Widgets\ClientWelcomeWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getHeading(): string
    {
        return $this->isAdmin() ? 'Dashboard' : 'Dashboard Klien';
    }

    public function getWidgets(): array
    {
        if ($this->isAdmin()) {
            return [
                WelcomeBannerWidget::class,
                AdminStatsOverview::class,
                EngagementStatsOverview::class,
                TopEngagedPostsTable::class,
            ];
        }

        return [
            ClientWelcomeWidget::class,
        ];
    }

    protected function isAdmin(): bool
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