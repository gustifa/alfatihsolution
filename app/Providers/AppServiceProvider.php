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

        // Deteksi otomatis Document Root domain yang sedang mengakses (aman untuk hosting multi-website)
        $targetStorage = storage_path('app/public');
        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? public_path();
        $activeStorageLink = rtrim($documentRoot, '/') . '/storage';

        if (is_dir($documentRoot) && ! file_exists($activeStorageLink) && ! is_link($activeStorageLink)) {
            @symlink($targetStorage, $activeStorageLink);
        }

        // Cadangan untuk folder public/storage di dalam direktori proyek Laravel
        $defaultPublicStorage = public_path('storage');
        if (is_dir(public_path()) && ! file_exists($defaultPublicStorage) && ! is_link($defaultPublicStorage)) {
            @symlink($targetStorage, $defaultPublicStorage);
        }
    }
}