<?php

namespace App\Filament\Resources\Shield\CustomRoleResource\Pages;

use App\Filament\Resources\Shield\CustomRoleResource;
use App\Services\ShieldGeneratorService;
use BezhanSalleh\FilamentShield\Resources\RoleResource\Pages\ListRoles as BaseListRoles;
use Filament\Actions;
use Filament\Notifications\Notification;

class ListRoles extends BaseListRoles
{
    protected function getHeaderActions(): array
    {
        $actions = parent::getHeaderActions();

        array_unshift(
            $actions,
            Actions\Action::make('generate_shield')
                ->label('Generate Shield')
                ->icon('heroicon-o-shield-check')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Generate & Sinkronkan Filament Shield')
                ->modalDescription('Menjalankan shield:generate --all, menyinkronkan permission ke Super Admin, membersihkan cache, dan mencatat output sukses ke log.')
                ->action(function (): void {
                    $result = app(ShieldGeneratorService::class)->generateAndSync('super_admin');

                    if (! $result['ok']) {
                        Notification::make()
                            ->title('Gagal Generate Shield')
                            ->body($result['output'] !== '' ? $result['output'] : 'Periksa storage/logs/laravel.log.')
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Sukses Generate Shield')
                        ->body("Total permission: {$result['total_permissions']} (role: {$result['role']}). Cek terminal / laravel.log untuk detail.")
                        ->success()
                        ->send();
                })
        );

        return $actions;
    }
}