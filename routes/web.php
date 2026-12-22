<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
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
| 2. Blog & Artikel SEO (Terhubung ke PublicController & app.blade.php)
|--------------------------------------------------------------------------
*/
Route::get('/berita', [PublicController::class, 'berita'])->name('berita.index');
Route::get('/berita/{slug}', [PublicController::class, 'beritaDetail'])->name('berita.detail');

/*
|--------------------------------------------------------------------------
| 3. Sitemap XML Dinamis & Halaman Legal/Profil Wajib Google AdSense
|--------------------------------------------------------------------------
*/
Route::get('/sitemap.xml', function () {
    $posts = Post::where('status', 'published')
        ->whereNotNull('published_at')
        ->where('published_at', '<=', now())
        ->latest('updated_at')
        ->get();

    $services = Service::where('is_active', true)->get();
    $products = Product::where('is_active', true)->get();

    $xml = '<?xml version="1.0" encoding="UTF-8"?>';
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

    // Halaman Utama & Statis (termasuk /tentang-kami)
    $staticUrls = ['/', '/tentang-kami', '/berita', '/privacy-policy', '/disclaimer', '/terms'];
    foreach ($staticUrls as $url) {
        $xml .= '<url><loc>' . url($url) . '</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>';
    }

    // Artikel Blog Published
    foreach ($posts as $post) {
        $xml .= '<url>';
        $xml .= '<loc>' . url('/berita/' . $post->slug) . '</loc>';
        $xml .= '<lastmod>' . $post->updated_at->toAtomString() . '</lastmod>';
        $xml .= '<changefreq>monthly</changefreq>';
        $xml .= '<priority>0.9</priority>';
        $xml .= '</url>';
    }

    // Layanan & Produk Aktif
    foreach ($services as $service) {
        $xml .= '<url><loc>' . url('/layanan/' . $service->slug) . '</loc><changefreq>monthly</changefreq><priority>0.7</priority></url>';
    }
    foreach ($products as $product) {
        $xml .= '<url><loc>' . url('/produk/' . $product->slug) . '</loc><changefreq>monthly</changefreq><priority>0.7</priority></url>';
    }

    $xml .= '</urlset>';

    return response($xml, 200)->header('Content-Type', 'application/xml');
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
    'seo' => [
        'title' => 'Disclaimer - Al-Fatih Solution',
        'description' => 'Sanggahan dan batasan tanggung jawab informasi pada website Al-Fatih Solution.',
        'url' => url('/disclaimer'),
    ]
]))->name('disclaimer');

Route::get('/terms', fn () => Inertia::render('Legal/Terms', [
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