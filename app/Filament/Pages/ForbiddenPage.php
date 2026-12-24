<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Facades\URL;

class ForbiddenPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';
    protected static ?string $title = '403 — Akses Ditolak';
    protected static ?string $slug = 'forbidden';
    protected static string $view = 'filament.pages.forbidden-page';
    protected static bool $shouldRegisterNavigation = false;

    public string $requestedUrl = '';

    public function mount(): void
    {
        $this->requestedUrl = (string) request()->query('url', url()->previous());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Dashboard')
                ->icon('heroicon-o-home')
                ->url(filament()->getCurrentPanel()?->getUrl() ?? '/admin'),

            Action::make('reset_cache')
                ->label('Reset Permission Cache')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false)
                ->requiresConfirmation()
                ->action(function (): void {
                    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
                    \Filament\Notifications\Notification::make()
                        ->title('Cache permission di-reset')
                        ->success()
                        ->send();
                }),
        ];
    }
}