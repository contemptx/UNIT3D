<?php

declare(strict_types=1);

/**
 * NOTICE OF LICENSE.
 *
 * UNIT3D Community Edition is open-sourced software licensed under the GNU Affero General Public License v3.0
 * The details is bundled with this project in the file LICENSE.txt.
 *
 * @project    UNIT3D Community Edition
 *
 * @author     HDVinnie <hdinnovations@protonmail.com>
 * @license    https://www.gnu.org/licenses/agpl-3.0.en.html/ GNU Affero General Public License v3.0
 */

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
            // BitTorrent v2 info_hash (32 bytes SHA-256)
            $table->binary('info_hash_v2', length: 32)->nullable()->after('info_hash');
            
            // Meta version: 1=v1, 2=v2, 3=hybrid
            $table->tinyInteger('meta_version')->default(1)->after('info_hash_v2');
            
            // Piece layers for v2 Merkle trees (can be large)
            $table->longText('piece_layers')->nullable()->after('meta_version');
            
            // File tree for v2 (JSON format)
            $table->json('file_tree_v2')->nullable()->after('piece_layers');
            
            // Piece length for v2 (must be power of 2)
            $table->integer('piece_length_v2')->nullable()->after('file_tree_v2');
            
            // Indexes for performance
            $table->index('info_hash_v2', 'idx_info_hash_v2');
            $table->index('meta_version', 'idx_meta_version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('torrents', function (Blueprint $table): void {
            $table->dropIndex('idx_info_hash_v2');
            $table->dropIndex('idx_meta_version');
            $table->dropColumn([
                'info_hash_v2',
                'meta_version', 
                'piece_layers',
                'file_tree_v2',
                'piece_length_v2'
            ]);
        });
    }
};