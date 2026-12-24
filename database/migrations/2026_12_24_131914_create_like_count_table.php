<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Posts: engagement, penjadwalan & highlight
        if (Schema::hasTable('posts')) {
            Schema::table('posts', function (Blueprint $table) {
                if (! Schema::hasColumn('posts', 'published_at')) {
                    $table->timestamp('published_at')->nullable()->after('status');
                }
                if (! Schema::hasColumn('posts', 'reading_time')) {
                    $table->unsignedSmallInteger('reading_time')->nullable()->after('published_at');
                }
                if (! Schema::hasColumn('posts', 'views_count')) {
                    $table->unsignedBigInteger('views_count')->default(0)->after('reading_time');
                }
                if (! Schema::hasColumn('posts', 'likes_count')) {
                    $table->unsignedBigInteger('likes_count')->default(0)->after('views_count');
                }
                if (! Schema::hasColumn('posts', 'comments_count')) {
                    $table->unsignedInteger('comments_count')->default(0)->after('likes_count');
                }
                if (! Schema::hasColumn('posts', 'is_featured')) {
                    $table->boolean('is_featured')->default(false)->after('comments_count');
                }
            });
        }

        // 2. Comments: audit moderasi & pelaporan
        if (Schema::hasTable('comments')) {
            Schema::table('comments', function (Blueprint $table) {
                if (! Schema::hasColumn('comments', 'approved_by')) {
                    $table->foreignId('approved_by')
                        ->nullable()
                        ->after('status')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('comments', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                }
                if (! Schema::hasColumn('comments', 'rejection_reason')) {
                    $table->string('rejection_reason', 255)->nullable()->after('approved_at');
                }
                if (! Schema::hasColumn('comments', 'reports_count')) {
                    $table->unsignedInteger('reports_count')->default(0)->after('rejection_reason');
                }
                if (! Schema::hasColumn('comments', 'flagged_at')) {
                    $table->timestamp('flagged_at')->nullable()->after('reports_count');
                }
            });
        }

        // 3. Users: pemantauan aktivitas akun
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('remember_token');
                }
                if (! Schema::hasColumn('users', 'last_seen_at')) {
                    $table->timestamp('last_seen_at')->nullable()->after('is_active');
                }
            });
        }

        // 4. Pivot Likes artikel
        if (! Schema::hasTable('post_likes')) {
            Schema::create('post_likes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['post_id', 'user_id']);
            });
        }

        // 5. Pivot Bookmark / Simpan artikel
        if (! Schema::hasTable('post_bookmarks')) {
            Schema::create('post_bookmarks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['post_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('post_bookmarks');
        Schema::dropIfExists('post_likes');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('users', 'last_seen_at') ? 'last_seen_at' : null,
                    Schema::hasColumn('users', 'is_active') ? 'is_active' : null,
                ]));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('comments')) {
            Schema::table('comments', function (Blueprint $table) {
                if (Schema::hasColumn('comments', 'approved_by')) {
                    $table->dropConstrainedForeignId('approved_by');
                }

                $cols = array_values(array_filter([
                    Schema::hasColumn('comments', 'flagged_at') ? 'flagged_at' : null,
                    Schema::hasColumn('comments', 'reports_count') ? 'reports_count' : null,
                    Schema::hasColumn('comments', 'rejection_reason') ? 'rejection_reason' : null,
                    Schema::hasColumn('comments', 'approved_at') ? 'approved_at' : null,
                ]));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('posts')) {
            Schema::table('posts', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('posts', 'is_featured') ? 'is_featured' : null,
                    Schema::hasColumn('posts', 'comments_count') ? 'comments_count' : null,
                    Schema::hasColumn('posts', 'likes_count') ? 'likes_count' : null,
                    Schema::hasColumn('posts', 'views_count') ? 'views_count' : null,
                    Schema::hasColumn('posts', 'reading_time') ? 'reading_time' : null,
                    Schema::hasColumn('posts', 'published_at') ? 'published_at' : null,
                ]));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};