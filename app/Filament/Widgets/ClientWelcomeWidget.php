<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class ClientWelcomeWidget extends Widget
{
    protected static string $view = 'filament.widgets.client-welcome';

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if (method_exists($user, 'hasAnyRole')) {
            try {
                if ($user->hasAnyRole(['super_admin', 'admin'])) {
                    return false;
                }
            } catch (\Throwable) {
                // Lanjut ke fallback di bawah jika guard/role bermasalah
            }
        }

        return ! in_array((string) ($user->role ?? ''), ['super_admin', 'admin'], true);
    }
}