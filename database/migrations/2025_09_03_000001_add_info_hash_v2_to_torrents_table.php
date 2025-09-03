<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('torrents', function (Blueprint $table): void {
            $table->binary('info_hash_v2')->nullable()->after('info_hash');
            $table->index('info_hash_v2', 'info_hash_v2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('torrents', function (Blueprint $table): void {
            $table->dropIndex('info_hash_v2');
            $table->dropColumn('info_hash_v2');
        });
    }
};

