<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'post_id',
        'user_id',
        'parent_id',
        'body',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'reports_count',
        'flagged_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'flagged_at' => 'datetime',
            'reports_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $syncCommentsCount = static function (?int $postId): void {
            if (! $postId) {
                return;
            }

            $approvedCount = static::query()
                ->where('post_id', $postId)
                ->where('status', 'approved')
                ->count();

            Post::query()
                ->whereKey($postId)
                ->update(['comments_count' => $approvedCount]);
        };

        static::created(function (Comment $comment) use ($syncCommentsCount): void {
            $syncCommentsCount($comment->post_id);
        });

        static::updated(function (Comment $comment) use ($syncCommentsCount): void {
            $syncCommentsCount($comment->post_id);

            if ($comment->wasChanged('post_id')) {
                $syncCommentsCount($comment->getOriginal('post_id'));
            }
        });

        static::deleted(function (Comment $comment) use ($syncCommentsCount): void {
            $syncCommentsCount($comment->post_id);
        });
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id')
            ->where('status', 'approved')
            ->with('user:id,name,avatar')
            ->oldest();
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }
}