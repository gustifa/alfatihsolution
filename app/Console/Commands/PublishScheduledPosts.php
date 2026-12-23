<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;

class PublishScheduledPosts extends Command
{
    protected $signature = 'posts:publish-scheduled';

    protected $description = 'Publikasikan artikel berstatus draft yang sudah mencapai waktu published_at';

    public function handle(): int
    {
        $count = Post::query()
            ->where('status', 'draft')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->update([
                'status' => 'published',
                'updated_at' => now(),
            ]);

        $this->info("Artikel terjadwal yang dipublikasikan: {$count}");

        return self::SUCCESS;
    }
}