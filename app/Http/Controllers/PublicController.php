<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CompanyProfile;
use App\Models\ConsultationOrder;
use App\Models\Portfolio;
use App\Models\Post;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceTicket;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PublicController extends Controller
{
    private function normalizeStorageUrl(mixed $raw, ?string $fallback = null): ?string
    {
        if (empty($raw) || ! is_string($raw)) {
            return $fallback;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return $fallback;
        }

        if (preg_match('#^https?://#i', $trimmed)) {
            return $trimmed;
        }

        $clean = ltrim($trimmed, '/');
        if (str_starts_with($clean, 'storage/')) {
            return asset($clean);
        }

        return asset('storage/' . $clean);
    }

    private function getFormattedProfil(): array
    {
        $profil = CompanyProfile::first();

        if (! $profil) {
            return [
                'nama' => 'Al-Fatih Solution',
                'slogan' => 'Software House & IT Solution',
                'logo' => null,
                'favicon' => null,
                'alamat' => 'Indonesia',
                'telepon' => '081234567890',
                'email' => 'admin@alfatihsolution.com',
                'hero_tagline' => 'Solusi Pembuatan Web, Aplikasi, Modul Ajar & Servis IT',
                'hero_title' => 'Tingkatkan Produktivitas Digital & Kebutuhan Teknologi Anda',
                'hero_subtitle' => '',
                'whatsapp_admin' => '6281234567890',
            ];
        }

        return [
            'nama' => $profil->nama_perusahaan,
            'slogan' => $profil->slogan,
            'logo' => $this->normalizeStorageUrl($profil->logo),
            'favicon' => $this->normalizeStorageUrl($profil->favicon),
            'alamat' => $profil->alamat,
            'telepon' => $profil->telepon,
            'email' => $profil->email,
            'hero_tagline' => $profil->hero_tagline,
            'hero_title' => $profil->hero_title,
            'hero_subtitle' => $profil->hero_subtitle,
            'whatsapp_admin' => $profil->whatsapp_admin
                ?: ($profil->telepon ? preg_replace('/[^0-9]/', '', $profil->telepon) : '6281234567890'),
        ];
    }

    public function index()
    {
        $profilData = $this->getFormattedProfil();

        return Inertia::render('Home', [
            'profil' => $profilData,
            'seo' => [
                'title' => $profilData['nama'] . ' - ' . $profilData['slogan'],
                'description' => $profilData['hero_subtitle'] ?: $profilData['hero_tagline'],
                'keywords' => 'software house, jasa pembuatan website, aplikasi sekolah, modul ajar, servis komputer',
                'image' => $profilData['logo'] ?? asset('images/logo.png'),
                'url' => url('/'),
                'type' => 'website',
            ],
            'services' => Service::where('is_active', true)->orderBy('urutan')->get(),
            'portfolios' => Portfolio::with('service')->where('is_featured', true)->latest()->take(6)->get(),
            'products' => Product::where('is_active', true)->latest()->take(6)->get(),
            'testimonials' => Testimonial::where('is_published', true)->orderByDesc('is_featured')->take(6)->get(),
            'posts' => Post::with(['category', 'author'])
                ->where('status', 'published')
                ->where(function ($q) {
                    $q->whereNull('published_at')
                        ->orWhere('published_at', '<=', now());
                })
                ->orderByRaw('COALESCE(published_at, created_at) DESC')
                ->take(3)
                ->get(),
        ]);
    }

    public function berita(Request $request)
    {
        $profilData = $this->getFormattedProfil();

        $isAuthenticated = (bool) $request->user();
        $onlyFeatured = $request->boolean('unggulan');
        $onlySaved = $isAuthenticated && $request->boolean('tersimpan');

        $query = Post::with(['category', 'author'])
            ->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });

        if ($onlyFeatured) {
            $query->where('is_featured', true);
        }

        if ($onlySaved) {
            $userId = $request->user()->id;
            $query->whereHas('bookmarkedBy', fn ($q) => $q->where('users.id', $userId));
        }

        if ($request->filled('kategori')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $request->kategori));
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->input('q'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                    ->orWhere('meta_description', 'ilike', "%{$search}%")
                    ->orWhere('content', 'ilike', "%{$search}%");
            });
        }

        $posts = $query->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->paginate(9)
            ->withQueryString();

        $categories = Category::withCount(['posts' => fn ($q) => $q->where('status', 'published')])->get();

        return Inertia::render('Berita', [
            'profil' => $profilData,
            'posts' => $posts,
            'categories' => $categories,
            'filters' => [
                'kategori' => $request->input('kategori'),
                'q' => $request->input('q'),
                'unggulan' => $onlyFeatured ? '1' : null,
                'tersimpan' => $onlySaved ? '1' : null,
            ],
            'seo' => [
                'title' => 'Blog & Artikel Teknologi, Edukasi & Servis IT | ' . $profilData['nama'],
                'description' => 'Kumpulan tutorial pemrograman web, panduan modul ajar kurikulum merdeka, dan tips perawatan serta servis perangkat IT.',
                'keywords' => 'blog teknologi, tutorial laravel, modul ajar, tips servis komputer',
                'image' => $profilData['logo'] ?? asset('images/logo.png'),
                'url' => url('/berita'),
                'type' => 'website',
            ],
        ]);
    }

    public function beritaDetail($slug)
    {
        $profilData = $this->getFormattedProfil();

        $post = Post::with(['category', 'author', 'tags'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->firstOrFail();

        if (Schema::hasTable('posts') && Schema::hasColumn('posts', 'views_count')) {
            $sessionKey = 'viewed_post_' . $post->id;
            $lastViewedAt = (int) session($sessionKey, 0);
            $cooldownSeconds = 30 * 60;

            if ($lastViewedAt === 0 || (now()->timestamp - $lastViewedAt) >= $cooldownSeconds) {
                session()->put($sessionKey, now()->timestamp);

                DB::transaction(function () use ($post) {
                    Post::whereKey($post->id)->increment('views_count');
                });

                $post->refresh();
            }
        }

        $relatedPosts = Post::with(['category', 'author'])
            ->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->where('id', '!=', $post->id)
            ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->take(3)
            ->get();

        $comments = collect();
        $commentsCount = 0;

        if (Schema::hasTable('comments')) {
            $comments = $post->comments()
                ->where('status', 'approved')
                ->whereNull('parent_id')
                ->with(['user:id,name,avatar', 'replies'])
                ->latest()
                ->get();

            $commentsCount = $post->comments()
                ->where('status', 'approved')
                ->count();
        }

        $user = auth()->user();
        $isLiked = false;
        $isBookmarked = false;

        if ($user) {
            if (Schema::hasTable('post_likes')) {
                $isLiked = $post->isLikedBy($user);
            }

            if (Schema::hasTable('post_bookmarks')) {
                $isBookmarked = $post->isBookmarkedBy($user);
            }
        }

        $metaTitle = ($post->meta_title ?: $post->title) . ' | ' . $profilData['nama'];
        $metaDesc = $post->meta_description ?: Str::limit(strip_tags($post->content), 155);
        $metaImage = $this->normalizeStorageUrl(
            $post->featured_image,
            $profilData['logo'] ?? asset('images/default-berita.jpg')
        );

        return Inertia::render('BeritaDetail', [
            'profil' => $profilData,
            'post' => $post,
            'relatedPosts' => $relatedPosts,
            'comments' => $comments,
            'commentsCount' => $commentsCount,
            'isLiked' => $isLiked,
            'isBookmarked' => $isBookmarked,
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
            ],
            'seo' => [
                'title' => $metaTitle,
                'description' => $metaDesc,
                'keywords' => $post->meta_keywords ?? '',
                'image' => $metaImage,
                'url' => url('/berita/' . $post->slug),
                'type' => 'article',
            ],
        ]);
    }

    public function trackService(Request $request)
    {
        $request->validate(['no_tiket' => 'required|string']);
        $ticket = ServiceTicket::with('teknisi')->where('no_tiket', trim($request->no_tiket))->first();

        if (! $ticket) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nomor tiket ' . e($request->no_tiket) . ' tidak ditemukan dalam sistem.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'no_tiket' => $ticket->no_tiket,
                'nama_pelanggan' => $ticket->nama_pelanggan,
                'perangkat' => $ticket->nama_perangkat,
                'status_servis' => ucfirst(str_replace('_', ' ', $ticket->status_servis)),
                'status_raw' => $ticket->status_servis,
                'keluhan' => $ticket->keluhan_kerusakan,
                'tindakan' => $ticket->tindakan_perbaikan ?: 'Perangkat dalam proses diagnosa oleh teknisi.',
                'biaya' => 'Rp ' . number_format($ticket->total_biaya, 0, ',', '.'),
                'status_bayar' => ucfirst($ticket->status_pembayaran),
                'tanggal_masuk' => $ticket->tanggal_masuk ? $ticket->tanggal_masuk->format('d M Y - H:i') . ' WIB' : '-',
            ],
        ]);
    }

    public function order(Request $request)
    {
        $validated = $request->validate([
            'nama_klien' => 'required|string|max:100',
            'no_whatsapp' => 'required|string|max:25',
            'service_id' => 'nullable|exists:services,id',
            'catatan_kebutuhan' => 'required|string|max:1000',
        ]);

        $order = ConsultationOrder::create($validated);
        $layanan = $order->service ? $order->service->nama_layanan : 'Konsultasi IT & Edukasi';

        $profil = CompanyProfile::first();
        $targetWa = $profil && $profil->whatsapp_admin
            ? preg_replace('/[^0-9]/', '', $profil->whatsapp_admin)
            : ($profil && $profil->telepon ? preg_replace('/[^0-9]/', '', $profil->telepon) : '6281234567890');

        if (str_starts_with($targetWa, '0')) {
            $targetWa = '62' . substr($targetWa, 1);
        }

        $namaPerusahaan = $profil->nama_perusahaan ?? 'Al-Fatih Solution';

        $pesan = urlencode(
            "Halo Admin {$namaPerusahaan},\n\n" .
            "Saya ingin memesan / konsultasi layanan:\n" .
            "• *Nama / Instansi*: {$order->nama_klien}\n" .
            "• *Layanan*: {$layanan}\n" .
            "• *Kebutuhan*:\n{$order->catatan_kebutuhan}\n\n" .
            "Mohon informasi estimasi biaya dan waktu pengerjaannya. Terima kasih!"
        );

        return response()->json([
            'status' => 'success',
            'redirect_wa' => "https://wa.me/{$targetWa}?text={$pesan}",
        ]);
    }
}