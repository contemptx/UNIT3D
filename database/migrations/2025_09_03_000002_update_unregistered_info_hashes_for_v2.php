<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Expand info_hash to support 32-byte hashes and add a version column (1=v1, 2=v2)
        DB::statement('ALTER TABLE `unregistered_info_hashes` DROP PRIMARY KEY');
        DB::statement('ALTER TABLE `unregistered_info_hashes` MODIFY `info_hash` VARBINARY(32) NOT NULL');
        DB::statement('ALTER TABLE `unregistered_info_hashes` ADD COLUMN `version` TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `user_id`');
        DB::statement('ALTER TABLE `unregistered_info_hashes` ADD PRIMARY KEY (`version`, `info_hash`, `user_id`)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to 20-byte fixed and remove version
        DB::statement('ALTER TABLE `unregistered_info_hashes` DROP PRIMARY KEY');
        DB::statement('ALTER TABLE `unregistered_info_hashes` DROP COLUMN `version`');
        DB::statement('ALTER TABLE `unregistered_info_hashes` MODIFY `info_hash` BINARY(20) NOT NULL');
        DB::statement('ALTER TABLE `unregistered_info_hashes` ADD PRIMARY KEY (`info_hash`, `user_id`)');
    }
};

