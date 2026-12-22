<?php

namespace App\Filament\Widgets;

use App\Models\CompanyProfile;
use Filament\Widgets\Widget;

class WelcomeBannerWidget extends Widget
{
    protected static string $view = 'filament.widgets.welcome-banner-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -10; // Selalu berada paling atas

    protected function getViewData(): array
    {
        return [
            'company' => CompanyProfile::first(),
            'user' => auth()->user(),
        ];
    }
}