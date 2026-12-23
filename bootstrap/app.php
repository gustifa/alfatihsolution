<?php

use App\Models\Post;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\TrackOnlineUser::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return null;
            }

            $cleanPath = ltrim($request->path(), '/');
            $isBerita = str_starts_with($cleanPath, 'berita');
            $slug = null;
            $reason = 'not_found';

            if ($isBerita && preg_match('#^berita/([^/]+)$#', $cleanPath, $matches)) {
                $slug = $matches[1];
                $post = Post::where('slug', $slug)->first();

                if ($post) {
                    if ($post->status === 'draft') {
                        $reason = 'draft';
                    } elseif ($post->published_at && $post->published_at->isFuture()) {
                        $reason = 'scheduled';
                    } elseif ($post->status === 'archived') {
                        $reason = 'archived';
                    }
                }
            }

            $latestPosts = Post::query()
                ->where('status', 'published')
                ->where(function ($q) {
                    $q->whereNull('published_at')
                        ->orWhere('published_at', '<=', now());
                })
                ->latest('published_at')
                ->limit(3)
                ->get(['id', 'title', 'slug', 'featured_image', 'published_at']);

            return Inertia::render('Errors/NotFound', [
                'status' => 404,
                'isBerita' => $isBerita,
                'reason' => $reason,
                'slug' => $slug,
                'requestedPath' => '/' . $cleanPath,
                'latestPosts' => $latestPosts,
                'seo' => [
                    'title' => $isBerita
                        ? 'Artikel Tidak Ditemukan - Alfatih Solution'
                        : 'Halaman Tidak Ditemukan - Alfatih Solution',
                    'description' => 'Halaman atau artikel yang Anda cari tidak tersedia atau belum dipublikasikan.',
                    'robots' => 'noindex, nofollow',
                ],
            ])->toResponse($request)->setStatusCode(404);
        });
    })->create();