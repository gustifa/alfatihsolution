<?php

use App\Models\Post;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\TrackOnlineUser::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Handler 419 (TokenMismatchException) untuk Livewire / AJAX / Web
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*') || $request->header('X-Livewire')) {
                return response()->json([
                    'message' => 'Sesi kedaluwarsa (419). Silakan muat ulang halaman.',
                ], 419);
            }

            $cleanPath = ltrim($request->path(), '/');
            $isAdmin = $cleanPath === 'admin' || str_starts_with($cleanPath, 'admin/');

            return redirect()->guest($isAdmin ? url('/admin/login') : url('/'))
                ->with('warning', 'Sesi Anda telah berakhir. Silakan login kembali.');
        });

        // Normalkan AuthorizationException menjadi AccessDeniedHttpException (403)
        $exceptions->map(function (AuthorizationException $e) {
            return new AccessDeniedHttpException($e->getMessage() ?: 'Akses ditolak.', $e);
        });

        $renderForbidden = function (Throwable $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => $e->getMessage() ?: 'Akses ditolak (403).',
                ], 403);
            }

            $cleanPath = ltrim($request->path(), '/');
            $isAdmin = $cleanPath === 'admin' || str_starts_with($cleanPath, 'admin/');

            if ($isAdmin) {
                $user = $request->user();
                $canResetCache = false;

                if ($user && method_exists($user, 'hasRole')) {
                    try {
                        $canResetCache = $user->hasRole('super_admin');
                    } catch (Throwable) {
                        $canResetCache = false;
                    }
                }

                $html = view('filament.errors.403', [
                    'status' => 403,
                    'message' => $e->getMessage() ?: 'Anda tidak memiliki izin untuk mengakses halaman atau aksi ini.',
                    'requestedPath' => '/' . $cleanPath,
                    'requestedUrl' => $request->fullUrl(),
                    'panelUrl' => url('/admin'),
                    'canResetCache' => $canResetCache,
                ])->render();

                return response($html, 403);
            }

            return Inertia::render('Errors/Forbidden', [
                'status' => 403,
                'message' => $e->getMessage() ?: 'Anda tidak memiliki izin untuk mengakses halaman ini.',
                'requestedPath' => '/' . $cleanPath,
                'seo' => [
                    'title' => 'Akses Ditolak (403) - Alfatih Solution',
                    'description' => 'Anda tidak memiliki izin untuk mengakses halaman ini.',
                    'robots' => 'noindex, nofollow',
                ],
            ])->toResponse($request)->setStatusCode(403);
        };

        // Handler global untuk AccessDeniedHttpException (403)
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) use ($renderForbidden) {
            return $renderForbidden($e, $request);
        });

        // Handler global untuk HttpException berstatus 403 (mis. abort(403))
        $exceptions->render(function (HttpException $e, Request $request) use ($renderForbidden) {
            if ($e->getStatusCode() !== 403) {
                return null;
            }

            return $renderForbidden($e, $request);
        });

        // Handler 404 yang sudah ada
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