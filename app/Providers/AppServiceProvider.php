<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Paksa HTTPS saat di server hosting produksi agar URL gambar & aset tidak terblokir
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Otomatis hubungkan storage/app/public ke public_html/storage (untuk struktur cPanel)
        $targetStorage = storage_path('app/public');
        $publicHtmlStorage = base_path('../public_html/storage');

        if (is_dir(base_path('../public_html')) && ! file_exists($publicHtmlStorage) && ! is_link($publicHtmlStorage)) {
            @symlink($targetStorage, $publicHtmlStorage);
        }

        // Otomatis hubungkan juga ke folder public/storage standar Laravel jika belum ada
        $defaultPublicStorage = public_path('storage');
        if (is_dir(public_path()) && ! file_exists($defaultPublicStorage) && ! is_link($defaultPublicStorage)) {
            @symlink($targetStorage, $defaultPublicStorage);
        }
    }
}