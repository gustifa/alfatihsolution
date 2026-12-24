<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostLike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostLikeController extends Controller
{
    public function toggle(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        abort_unless($post->status === 'published', 404);

        $userId = $request->user()->id;

        $liked = DB::transaction(function () use ($post, $userId): bool {
            $existing = PostLike::query()
                ->where('post_id', $post->id)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->delete();

                Post::query()
                    ->whereKey($post->id)
                    ->where('likes_count', '>', 0)
                    ->decrement('likes_count');

                return false;
            }

            PostLike::query()->create([
                'post_id' => $post->id,
                'user_id' => $userId,
            ]);

            Post::query()
                ->whereKey($post->id)
                ->increment('likes_count');

            return true;
        });

        $likesCount = (int) (Post::query()
            ->whereKey($post->id)
            ->value('likes_count') ?? 0);

        if ($request->expectsJson()) {
            return response()->json([
                'liked' => $liked,
                'likes_count' => $likesCount,
            ]);
        }

        return back()->with('success', $liked ? 'Artikel disukai.' : 'Like dibatalkan.');
    }
}