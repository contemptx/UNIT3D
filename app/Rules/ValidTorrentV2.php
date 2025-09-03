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

namespace App\Rules;

use App\Helpers\Bencode;
use App\Helpers\TorrentTools;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class ValidTorrentV2 implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!($value instanceof UploadedFile)) {
            $fail('The :attribute must be a valid file.');
            return;
        }

        try {
            $decodedTorrent = Bencode::bdecode_file($value->getRealPath());
        } catch (\Exception $e) {
            $fail('The :attribute is not a valid torrent file.');
            return;
        }

        // Check if v2 support is enabled
        if (!config('torrent.v2_support', false)) {
            $metaVersion = Bencode::get_meta_version($decodedTorrent);
            if ($metaVersion >= 2) {
                $fail('BitTorrent v2 torrents are not currently supported on this tracker.');
                return;
            }
        }

        // Validate torrent structure
        $errors = TorrentTools::validateTorrent($decodedTorrent);
        if (!empty($errors)) {
            $fail('Torrent validation failed: ' . implode(', ', $errors));
            return;
        }

        // v2-specific validations
        $metaVersion = Bencode::get_meta_version($decodedTorrent);
        if ($metaVersion >= 2) {
            $this->validateV2Specific($decodedTorrent, $fail);
        }
    }

    /**
     * Validate v2-specific requirements.
     */
    private function validateV2Specific(array $decodedTorrent, Closure $fail): void
    {
        // Check piece length
        if (isset($decodedTorrent['info']['piece length'])) {
            $pieceLength = (int) $decodedTorrent['info']['piece length'];
            $minPieceLength = config('torrent.v2_min_piece_length', 16384);
            
            if ($pieceLength < $minPieceLength) {
                $fail("v2 torrent piece length must be at least {$minPieceLength} bytes.");
                return;
            }
        }

        // Check piece layers size
        if (isset($decodedTorrent['piece layers'])) {
            $pieceLayersSize = strlen(Bencode::bencode($decodedTorrent['piece layers']));
            $maxSize = config('torrent.v2_max_piece_layers_size', 10485760);
            
            if ($pieceLayersSize > $maxSize) {
                $fail("v2 torrent piece layers are too large (max: {$maxSize} bytes).");
                return;
            }
        }

        // Validate hybrid torrent requirements
        if (!config('torrent.hybrid_torrents', true)) {
            $hasV1 = isset($decodedTorrent['info']['pieces']);
            $hasV2 = isset($decodedTorrent['info']['meta version']) && $decodedTorrent['info']['meta version'] === 2;
            
            if ($hasV1 && $hasV2) {
                $fail('Hybrid torrents (v1+v2) are not allowed on this tracker.');
                return;
            }
        }
    }
}