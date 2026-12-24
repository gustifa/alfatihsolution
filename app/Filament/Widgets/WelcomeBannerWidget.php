<?php

namespace App\Filament\Widgets;

use App\Models\CompanyProfile;
use Filament\Widgets\Widget;

class WelcomeBannerWidget extends Widget
{
    protected static string $view = 'filament.widgets.welcome-banner-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -10; // Selalu berada paling atas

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

    protected function getViewData(): array
    {
        return [
            'company' => CompanyProfile::first(),
            'user' => auth()->user(),
        ];
    }
}