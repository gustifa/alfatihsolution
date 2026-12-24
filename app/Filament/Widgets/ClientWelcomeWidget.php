<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class ClientWelcomeWidget extends Widget
{
    protected static string $view = 'filament.widgets.client-welcome';

    protected int | string | array $columnSpan = 'full';
}