<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Schema;

class ClientOrdersOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $userId = auth()->id();

        $ordersCount = 0;
        if ($userId && class_exists(\App\Models\ConsultationOrder::class) && Schema::hasColumn('consultation_orders', 'user_id')) {
            $ordersCount = \App\Models\ConsultationOrder::where('user_id', $userId)->count();
        }

        $ticketsCount = 0;
        if ($userId && class_exists(\App\Models\ServiceTicket::class) && Schema::hasColumn('service_tickets', 'user_id')) {
            $ticketsCount = \App\Models\ServiceTicket::where('user_id', $userId)->count();
        }

        return [
            Stat::make('Order Konsultasi Saya', $ordersCount)
                ->description('Permintaan konsultasi Anda')
                ->color('primary'),

            Stat::make('Tiket Servis Saya', $ticketsCount)
                ->description('Status perangkat / servis Anda')
                ->color('info'),
        ];
    }
}