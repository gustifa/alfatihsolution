<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\User;

class CommentModeration
{
    public const AUTO_APPROVE_PERMISSION = 'auto_approve_comments';

    public const FALLBACK_ROLES = [
        'super_admin',
        'admin',
        'Blogger',
    ];

    public const MAX_LINKS_FOR_TRUSTED_USER = 3;

    public const MAX_LINKS_FOR_RETURNING_USER = 1;

    public const MIN_APPROVED_COMMENTS_FOR_TRUST = 3;

    public static function resolveInitialStatus(?User $user, string $body): string
    {
        if (! $user) {
            return 'pending';
        }

        $linkCount = self::countLinks($body);

        if (self::hasAutoApproveAccess($user) && $linkCount <= self::MAX_LINKS_FOR_TRUSTED_USER) {
            return 'approved';
        }

        if (self::isTrustedReturningUser($user) && $linkCount <= self::MAX_LINKS_FOR_RETURNING_USER) {
            return 'approved';
        }

        return 'pending';
    }

    public static function hasAutoApproveAccess(User $user): bool
    {
        try {
            if (method_exists($user, 'can') && $user->can(self::AUTO_APPROVE_PERMISSION)) {
                return true;
            }
        } catch (\Throwable) {
            // Lanjut ke fallback role jika permission belum terdaftar
        }

        if (method_exists($user, 'hasAnyRole')) {
            try {
                return $user->hasAnyRole(self::FALLBACK_ROLES);
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
    }

    public static function isTrustedReturningUser(User $user): bool
    {
        $approvedCount = Comment::query()
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->count();

        return $approvedCount >= self::MIN_APPROVED_COMMENTS_FOR_TRUST;
    }

    public static function countLinks(string $body): int
    {
        $matches = preg_match_all('/https?:\/\/|www\./i', $body);

        return $matches === false ? 0 : $matches;
    }
}