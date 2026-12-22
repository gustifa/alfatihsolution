<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_settings')) {
            Schema::create('ai_settings', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // Contoh: Gemini Utama, Groq Cepat, OpenAI
                $table->string('provider'); // gemini, groq, openrouter, openai
                $table->text('api_key')->nullable(); // Disimpan terenkripsi
                $table->string('model'); // Contoh: gemini-2.5-flash, llama-3.3-70b-versatile, gpt-4o-mini
                $table->boolean('is_active')->default(true);
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });
        } else {
            Schema::table('ai_settings', function (Blueprint $table) {
                if (! Schema::hasColumn('ai_settings', 'api_key')) {
                    $table->text('api_key')->nullable()->after('model');
                }
                if (! Schema::hasColumn('ai_settings', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('api_key');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_settings');
    }
};