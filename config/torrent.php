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

return [
    /*
    |--------------------------------------------------------------------------
    | Download Check Page
    |--------------------------------------------------------------------------
    |
    | Weather Or Not User Will Be Stopped At Download Check Page Or Not
    |
    */

    'download_check_page' => 0,

    /*
    |--------------------------------------------------------------------------
    | Source Value
    |--------------------------------------------------------------------------
    |
    | Torrent Source Value
    |
    */

    'source' => 'UNIT3D',

    /*
    |--------------------------------------------------------------------------
    | Created By
    |--------------------------------------------------------------------------
    |
    | Created By Value
    |
    */

    'created_by'        => 'Edited by UNIT3D',
    'created_by_append' => true,

    /*
    |--------------------------------------------------------------------------
    | Comment
    |--------------------------------------------------------------------------
    |
    | Comment Value
    |
    */

    'comment' => 'This torrent was downloaded from UNIT3D',

    /*
    |--------------------------------------------------------------------------
    | Magnet
    |--------------------------------------------------------------------------
    |
    | Enable/Disable magnet links
    |
    */

    'magnet' => 0,

    /*
    |--------------------------------------------------------------------------
    | BitTorrent v2 Support
    |--------------------------------------------------------------------------
    |
    | Enable/Disable BitTorrent v2 and hybrid torrent support
    |
    */

    'v2_support' => true,
    'hybrid_torrents' => true,
    'force_piece_alignment' => false,

    /*
    |--------------------------------------------------------------------------
    | v2 Validation
    |--------------------------------------------------------------------------
    |
    | Validation settings for v2 torrents
    |
    */

    'v2_min_piece_length' => 16384, // 16KB minimum
    'v2_max_piece_layers_size' => 10485760, // 10MB max piece layers
];
