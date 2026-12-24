<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Support\CommentModeration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PostCommentController extends Controller
{
    public function store(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->status === 'published', 404);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:5', 'max:2000'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
        ], [
            'body.required' => 'Komentar tidak boleh kosong.',
            'body.min' => 'Komentar minimal 5 karakter.',
            'body.max' => 'Komentar maksimal 2000 karakter.',
        ]);

        $cleanBody = trim(strip_tags($validated['body']));
        if (mb_strlen($cleanBody) < 5) {
            return back()->withErrors(['body' => 'Komentar minimal 5 karakter.']);
        }

        $user = $request->user();

        // Cegah komentar identik berulang dalam 2 menit terakhir
        $isDuplicate = Comment::query()
            ->where('post_id', $post->id)
            ->where('user_id', $user->id)
            ->where('body', $cleanBody)
            ->where('created_at', '>=', now()->subMinutes(2))
            ->exists();

        if ($isDuplicate) {
            return back()->withErrors(['body' => 'Komentar yang sama baru saja dikirim.']);
        }

        $parentId = null;
        if (! empty($validated['parent_id'])) {
            $parent = Comment::query()
                ->where('id', $validated['parent_id'])
                ->where('post_id', $post->id)
                ->where('status', 'approved')
                ->first();

            $parentId = $parent?->id;
        }

        $status = CommentModeration::resolveInitialStatus($user, $cleanBody);
        $isApproved = $status === 'approved';

        Comment::create([
            'post_id' => $post->id,
            'user_id' => $user->id,
            'parent_id' => $parentId,
            'body' => $cleanBody,
            'status' => $status,
            'approved_by' => $isApproved ? $user->id : null,
            'approved_at' => $isApproved ? now() : null,
            'rejection_reason' => null,
        ]);

        $message = $isApproved
            ? 'Komentar Anda berhasil diterbitkan.'
            : 'Komentar terkirim dan menunggu moderasi admin.';

        return back()->with('success', $message);
    }
}