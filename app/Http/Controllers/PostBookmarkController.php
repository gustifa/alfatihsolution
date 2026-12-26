<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostBookmark;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class PostBookmarkController extends Controller
{
    public function index(Request $request): Response
    {
        $posts = $request->user()
            ->bookmarkedPosts()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->where('status', 'published')
            ->orderByPivot('created_at', 'desc')
            ->paginate(9)
            ->withQueryString();

        return inertia('BeritaTersimpan', [
            'posts' => $posts,
        ])
            ->toResponse($request)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function toggle(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        abort_unless($post->status === 'published', 404);

        $userId = $request->user()->id;

        $bookmarked = DB::transaction(function () use ($post, $userId): bool {
            $existing = PostBookmark::query()
                ->where('post_id', $post->id)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->delete();

                return false;
            }

            PostBookmark::query()->create([
                'post_id' => $post->id,
                'user_id' => $userId,
            ]);

            return true;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'bookmarked' => $bookmarked,
            ]);
        }

        return back()->with(
            'success',
            $bookmarked ? 'Artikel disimpan ke daftar bacaan.' : 'Artikel dihapus dari daftar bacaan.'
        );
    }
}