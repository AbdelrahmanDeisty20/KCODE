<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            if (!Schema::hasColumn('reviews', 'comment_en')) {
                $table->text('comment_en')->nullable()->after('comment');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'name_en')) {
                $table->string('name_en')->nullable()->after('name');
            }
            if (!Schema::hasColumn('users', 'city_en')) {
                $table->string('city_en')->nullable()->after('city');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            if (Schema::hasColumn('reviews', 'comment_en')) {
                $table->dropColumn('comment_en');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $drop = [];
            if (Schema::hasColumn('users', 'name_en')) {
                $drop[] = 'name_en';
            }
            if (Schema::hasColumn('users', 'city_en')) {
                $drop[] = 'city_en';
            }
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
