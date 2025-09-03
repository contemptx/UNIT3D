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
        Schema::table('peers', function (Blueprint $table): void {
            // Allow longer peer_id for v2 (can be up to 32 bytes)
            $table->string('peer_id', 64)->nullable()->change();
            
            // Store hash version for tracking
            $table->tinyInteger('hash_version')->default(1)->after('hash');
            
            // Index for performance
            $table->index('hash_version', 'idx_hash_version');
        });

        Schema::table('unregistered_info_hashes', function (Blueprint $table): void {
            // Allow v2 info_hash (32 bytes)
            $table->binary('info_hash', length: 32)->change();
            
            // Track hash version
            $table->tinyInteger('hash_version')->default(1)->after('info_hash');
            
            $table->index('hash_version', 'idx_unregistered_hash_version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peers', function (Blueprint $table): void {
            $table->dropIndex('idx_hash_version');
            $table->dropColumn('hash_version');
            $table->string('peer_id', 60)->nullable()->change();
        });

        Schema::table('unregistered_info_hashes', function (Blueprint $table): void {
            $table->dropIndex('idx_unregistered_hash_version');
            $table->dropColumn('hash_version');
            $table->binary('info_hash', length: 20)->change();
        });
    }
};