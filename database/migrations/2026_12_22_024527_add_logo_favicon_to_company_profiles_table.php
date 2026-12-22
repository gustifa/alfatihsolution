<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('company_profiles', 'logo')) {
                $table->string('logo')->nullable()->after('slogan');
            }
            if (!Schema::hasColumn('company_profiles', 'favicon')) {
                $table->string('favicon')->nullable()->after('logo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropColumn(['logo', 'favicon']);
        });
    }
};