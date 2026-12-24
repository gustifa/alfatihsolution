<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class ClientWelcomeWidget extends BaseDashboard
{
    public function getHeading(): string
    {
        return $this->isAdmin() ? 'Dashboard' : 'Dashboard Klien';
    }

    public function getWidgets(): array
    {
        if ($this->isAdmin()) {
            return [
                \App\Filament\Widgets\WelcomeBannerWidget::class,
                \App\Filament\Widgets\AdminStatsOverview::class,
            ];
        }

        return [
            \App\Filament\Widgets\ClientWelcomeWidget::class,
            \App\Filament\Widgets\ClientOrdersOverview::class,
        ];
    }

    protected function isAdmin(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return method_exists($user, 'hasRole')
            ? $user->hasAnyRole(['super_admin', 'admin'])
            : false;
    }
}