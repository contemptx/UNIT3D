<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('torrents', function (Blueprint $table): void {
            // Allow v1 hash to be nullable so v2-only torrents are supported
            $table->binary('info_hash', length: 20, fixed: true)->nullable()->change();

            // Add v2 (SHA-256) info hash column
            $table->binary('info_hash_v2', length: 32, fixed: true)->nullable();
            $table->index('info_hash_v2', 'torrents_info_hash_v2_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('torrents', function (Blueprint $table): void {
            // Drop index and column for v2
            $table->dropIndex('torrents_info_hash_v2_index');
            $table->dropColumn('info_hash_v2');

            // Make v1 column NOT NULL again
            $table->binary('info_hash', length: 20, fixed: true)->nullable(false)->change();
        });
    }
};

