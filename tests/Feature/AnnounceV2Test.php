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

namespace Tests\Feature;

use App\Models\Torrent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnounceV2Test extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_accepts_v1_announce()
    {
        $torrent = Torrent::factory()->create([
            'info_hash' => random_bytes(20),
            'meta_version' => 1
        ]);
        
        $response = $this->get(route('announce', [
            'passkey' => $this->user->passkey,
            'info_hash' => $torrent->info_hash,
            'peer_id' => random_bytes(20),
            'port' => 6881,
            'uploaded' => 0,
            'downloaded' => 0,
            'left' => 1024,
        ]));
        
        $response->assertStatus(200);
    }

    /** @test */
    public function it_accepts_v2_announce()
    {
        $infoHashV2 = random_bytes(32);
        $torrent = Torrent::factory()->create([
            'info_hash' => random_bytes(20), // Still need v1 hash for database
            'info_hash_v2' => $infoHashV2,
            'meta_version' => 2
        ]);
        
        $response = $this->get(route('announce', [
            'passkey' => $this->user->passkey,
            'info_hash' => $infoHashV2,
            'peer_id' => random_bytes(20),
            'port' => 6881,
            'uploaded' => 0,
            'downloaded' => 0,
            'left' => 1024,
        ]));
        
        $response->assertStatus(200);
    }

    /** @test */
    public function it_accepts_hybrid_announce_with_v1_hash()
    {
        $infoHashV1 = random_bytes(20);
        $infoHashV2 = random_bytes(32);
        
        $torrent = Torrent::factory()->create([
            'info_hash' => $infoHashV1,
            'info_hash_v2' => $infoHashV2,
            'meta_version' => 3
        ]);
        
        $response = $this->get(route('announce', [
            'passkey' => $this->user->passkey,
            'info_hash' => $infoHashV1,
            'peer_id' => random_bytes(20),
            'port' => 6881,
            'uploaded' => 0,
            'downloaded' => 0,
            'left' => 1024,
        ]));
        
        $response->assertStatus(200);
    }

    /** @test */
    public function it_accepts_hybrid_announce_with_v2_hash()
    {
        $infoHashV1 = random_bytes(20);
        $infoHashV2 = random_bytes(32);
        
        $torrent = Torrent::factory()->create([
            'info_hash' => $infoHashV1,
            'info_hash_v2' => $infoHashV2,
            'meta_version' => 3
        ]);
        
        $response = $this->get(route('announce', [
            'passkey' => $this->user->passkey,
            'info_hash' => $infoHashV2,
            'peer_id' => random_bytes(20),
            'port' => 6881,
            'uploaded' => 0,
            'downloaded' => 0,
            'left' => 1024,
        ]));
        
        $response->assertStatus(200);
    }

    /** @test */
    public function it_rejects_invalid_info_hash_length()
    {
        $response = $this->get(route('announce', [
            'passkey' => $this->user->passkey,
            'info_hash' => random_bytes(15), // Invalid length
            'peer_id' => random_bytes(20),
            'port' => 6881,
            'uploaded' => 0,
            'downloaded' => 0,
            'left' => 1024,
        ]));
        
        $response->assertStatus(200); // Returns bencoded error
        $this->assertStringContainsString('failure reason', $response->getContent());
    }

    /** @test */
    public function it_tracks_unregistered_v2_hashes()
    {
        $infoHashV2 = random_bytes(32);
        
        $response = $this->get(route('announce', [
            'passkey' => $this->user->passkey,
            'info_hash' => $infoHashV2,
            'peer_id' => random_bytes(20),
            'port' => 6881,
            'uploaded' => 0,
            'downloaded' => 0,
            'left' => 1024,
        ]));
        
        $response->assertStatus(200);
        $this->assertStringContainsString('failure reason', $response->getContent());
        
        $this->assertDatabaseHas('unregistered_info_hashes', [
            'user_id' => $this->user->id,
            'info_hash' => $infoHashV2,
            'hash_version' => 2
        ]);
    }
}