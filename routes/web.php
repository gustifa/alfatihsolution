<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\PostCommentController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TrackingController;
use App\Models\CompanyProfile;
use App\Models\Post;
use App\Models\Service;
use App\Models\Product;
use App\Models\ServiceTicket;
use App\Models\Presensi;
use App\Models\ProfilSekolah;
use App\Models\GuruStaff;
use App\Models\SaranaPrasarana;
use App\Models\Siswa;

/*
|--------------------------------------------------------------------------
| 1. Halaman Utama, Layanan & Konsultasi (Al-Fatih Solution)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicController::class, 'index'])->name('home');
Route::post('/track-service', [PublicController::class, 'trackService'])->name('service.track');
Route::post('/order-konsultasi', [PublicController::class, 'order'])->name('order.store');

/*
|--------------------------------------------------------------------------
| 2. Blog & Artikel SEO + Komentar (Terhubung ke PublicController & app.blade.php)
|--------------------------------------------------------------------------
*/
Route::get('/berita', [PublicController::class, 'berita'])->name('berita.index');
Route::get('/berita/{slug}', [PublicController::class, 'beritaDetail'])->name('berita.detail');
Route::post('/berita/{post:slug}/comments', [PostCommentController::class, 'store'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('berita.comments.store');

/*
|--------------------------------------------------------------------------
| 2b. Autentikasi Google OAuth (Komentar & Akun Pengunjung)
|--------------------------------------------------------------------------
*/
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
    ->middleware('throttle:20,1')
    ->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware('throttle:20,1')
    ->name('auth.google.callback');
Route::post('/auth/logout', [GoogleAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('auth.logout');

/*
|--------------------------------------------------------------------------
| 3. Sitemap XML Dinamis & Halaman Legal/Profil Wajib Google AdSense
|--------------------------------------------------------------------------
*/
Route::get('/sitemap.xml', function () {
    $posts = Post::query()
        ->where('status', 'published')
        ->whereNotNull('published_at')
        ->where('published_at', '<=', now())
        ->latest('updated_at')
        ->get(['slug', 'updated_at', 'created_at']);

    $services = Schema::hasTable('services')
        ? Service::where('is_active', true)->get(['slug', 'updated_at', 'created_at'])
        : collect();

    $products = Schema::hasTable('products')
        ? Product::where('is_active', true)->get(['slug', 'updated_at', 'created_at'])
        : collect();

    $xml = '<?xml version="1.0" encoding="UTF-8"?>';
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

    // Halaman Utama & Statis
    $staticUrls = [
        ['path' => '/', 'freq' => 'daily', 'priority' => '1.0'],
        ['path' => '/berita', 'freq' => 'daily', 'priority' => '0.9'],
        ['path' => '/tentang-kami', 'freq' => 'monthly', 'priority' => '0.8'],
        ['path' => '/privacy-policy', 'freq' => 'yearly', 'priority' => '0.5'],
        ['path' => '/disclaimer', 'freq' => 'yearly', 'priority' => '0.5'],
        ['path' => '/terms', 'freq' => 'yearly', 'priority' => '0.5'],
    ];

    foreach ($staticUrls as $item) {
        $xml .= '<url>';
        $xml .= '<loc>' . e(url($item['path'])) . '</loc>';
        $xml .= '<changefreq>' . $item['freq'] . '</changefreq>';
        $xml .= '<priority>' . $item['priority'] . '</priority>';
        $xml .= '</url>';
    }

    // Artikel Blog Published
    foreach ($posts as $post) {
        $lastmod = $post->updated_at ?? $post->created_at;
        $xml .= '<url>';
        $xml .= '<loc>' . e(url('/berita/' . $post->slug)) . '</loc>';
        if ($lastmod) {
            $xml .= '<lastmod>' . $lastmod->toAtomString() . '</lastmod>';
        }
        $xml .= '<changefreq>weekly</changefreq>';
        $xml .= '<priority>0.8</priority>';
        $xml .= '</url>';
    }

    // Layanan & Produk Aktif (pastikan route /layanan/{slug} & /produk/{slug} tersedia)
    foreach ($services as $service) {
        $lastmod = $service->updated_at ?? $service->created_at;
        $xml .= '<url>';
        $xml .= '<loc>' . e(url('/layanan/' . $service->slug)) . '</loc>';
        if ($lastmod) {
            $xml .= '<lastmod>' . $lastmod->toAtomString() . '</lastmod>';
        }
        $xml .= '<changefreq>monthly</changefreq>';
        $xml .= '<priority>0.7</priority>';
        $xml .= '</url>';
    }

    foreach ($products as $product) {
        $lastmod = $product->updated_at ?? $product->created_at;
        $xml .= '<url>';
        $xml .= '<loc>' . e(url('/produk/' . $product->slug)) . '</loc>';
        if ($lastmod) {
            $xml .= '<lastmod>' . $lastmod->toAtomString() . '</lastmod>';
        }
        $xml .= '<changefreq>monthly</changefreq>';
        $xml .= '<priority>0.7</priority>';
        $xml .= '</url>';
    }

    $xml .= '</urlset>';

    return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

Route::get('/tentang-kami', fn () => Inertia::render('About', [
    'company' => CompanyProfile::first(),
    'seo' => [
        'title' => 'Tentang Kami - Al-Fatih Solution | Software House & IT Solution',
        'description' => 'Mengenal lebih dekat Al-Fatih Solution, Software House dan penyedia layanan IT di Bukittinggi, Sumatera Barat.',
        'url' => url('/tentang-kami'),
    ]
]))->name('about');

Route::get('/privacy-policy', fn () => Inertia::render('Legal/PrivacyPolicy', [
    'company' => CompanyProfile::first(),
    'seo' => [
        'title' => 'Kebijakan Privasi - Al-Fatih Solution',
        'description' => 'Kebijakan privasi dan perlindungan data pengunjung website Al-Fatih Solution.',
        'url' => url('/privacy-policy'),
    ]
]))->name('privacy');

Route::get('/disclaimer', fn () => Inertia::render('Legal/Disclaimer', [
    'company' => CompanyProfile::first(),
    'seo' => [
        'title' => 'Disclaimer - Al-Fatih Solution',
        'description' => 'Sanggahan dan batasan tanggung jawab informasi pada website Al-Fatih Solution.',
        'url' => url('/disclaimer'),
    ]
]))->name('disclaimer');

Route::get('/terms', fn () => Inertia::render('Legal/Terms', [
    'company' => CompanyProfile::first(),
    'seo' => [
        'title' => 'Syarat & Ketentuan - Al-Fatih Solution',
        'description' => 'Syarat dan ketentuan penggunaan layanan serta produk digital Al-Fatih Solution.',
        'url' => url('/terms'),
    ]
]))->name('terms');

/*
|--------------------------------------------------------------------------
| 4. Modul Sistem Informasi Sekolah, Presensi & Cetak Tiket Admin
|--------------------------------------------------------------------------
*/
Route::get('/kiosk', function () {
    return view('kiosk');
});

Route::get('/kehadiran', function () {
    $hariIni = now()->toDateString();
    $presensiHariIni = Presensi::with('siswa')
        ->where('tanggal', $hariIni)
        ->orderBy('updated_at', 'desc')
        ->get();

    return Inertia::render('Kehadiran', [
        'presensi' => $presensiHariIni,
        'tanggal' => now()->translatedFormat('l, d F Y'),
    ]);
});

Route::get('/profil', function () {
    return Inertia::render('Profil', [
        'profil' => ProfilSekolah::first(),
        'guruStaff' => GuruStaff::orderBy('kategori')->get(),
        'sarpras' => SaranaPrasarana::all(),
    ]);
});

Route::get('/guru-staf', function () {
    return Inertia::render('Frontend/DirektoriGuru', [
        'dataGuru' => GuruStaff::all(),
    ]);
});

Route::get('/siswa', function () {
    return Inertia::render('Frontend/DirektoriSiswa', [
        'dataSiswa' => Siswa::all(),
    ]);
});

Route::get('/admin/service-tickets/{record}/print', function ($record) {
    $ticket = ServiceTicket::findOrFail($record);
    return view('print.service-ticket', compact('ticket'));
})->name('service-tickets.print')->middleware(['auth']);

Route::middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::post('/berita/{post:slug}/like', [\App\Http\Controllers\PostLikeController::class, 'toggle'])
        ->name('posts.like.toggle');
    Route::post('/berita/{post:slug}/bookmark', [\App\Http\Controllers\PostBookmarkController::class, 'toggle'])
        ->name('posts.bookmark.toggle');
    Route::get('/tersimpan', [\App\Http\Controllers\PostBookmarkController::class, 'index'])
        ->name('posts.bookmarks.index');
});