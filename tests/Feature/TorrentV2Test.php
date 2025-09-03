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

use App\Helpers\Bencode;
use App\Helpers\TorrentTools;
use App\Models\Torrent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TorrentV2Test extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** @test */
    public function it_can_detect_torrent_v1()
    {
        $torrentData = $this->createSampleTorrentV1();
        $metaVersion = Bencode::get_meta_version($torrentData);
        
        $this->assertEquals(1, $metaVersion);
    }

    /** @test */
    public function it_can_detect_torrent_v2()
    {
        $torrentData = $this->createSampleTorrentV2();
        $metaVersion = Bencode::get_meta_version($torrentData);
        
        $this->assertEquals(2, $metaVersion);
    }

    /** @test */
    public function it_can_detect_hybrid_torrent()
    {
        $torrentData = $this->createSampleHybridTorrent();
        $metaVersion = Bencode::get_meta_version($torrentData);
        
        $this->assertEquals(3, $metaVersion);
    }

    /** @test */
    public function it_can_generate_v1_info_hash()
    {
        $torrentData = $this->createSampleTorrentV1();
        $infoHash = Bencode::get_infohash($torrentData);
        
        $this->assertEquals(20, strlen($infoHash));
    }

    /** @test */
    public function it_can_generate_v2_info_hash()
    {
        $torrentData = $this->createSampleTorrentV2();
        $infoHash = Bencode::get_infohash_v2($torrentData);
        
        $this->assertEquals(32, strlen($infoHash));
    }

    /** @test */
    public function it_validates_v2_torrent_structure()
    {
        $torrentData = $this->createSampleTorrentV2();
        $errors = TorrentTools::validateTorrent($torrentData);
        
        $this->assertEmpty($errors);
    }

    /** @test */
    public function it_rejects_invalid_v2_piece_length()
    {
        $torrentData = $this->createSampleTorrentV2();
        $torrentData['info']['piece length'] = 8192; // Too small
        
        $errors = TorrentTools::validateTorrent($torrentData);
        
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('piece length', implode(' ', $errors));
    }

    /** @test */
    public function torrent_model_can_identify_version()
    {
        $torrent = Torrent::factory()->create(['meta_version' => 2]);
        
        $this->assertTrue($torrent->isV2Compatible());
        $this->assertFalse($torrent->isHybrid());
    }

    /** @test */
    public function torrent_model_can_identify_hybrid()
    {
        $torrent = Torrent::factory()->create(['meta_version' => 3]);
        
        $this->assertTrue($torrent->isV2Compatible());
        $this->assertTrue($torrent->isHybrid());
    }

    /** @test */
    public function it_can_find_torrent_by_v1_hash()
    {
        $infoHash = random_bytes(20);
        $torrent = Torrent::factory()->create([
            'info_hash' => $infoHash,
            'meta_version' => 1
        ]);
        
        $found = Torrent::byInfoHash($infoHash)->first();
        
        $this->assertEquals($torrent->id, $found->id);
    }

    /** @test */
    public function it_can_find_torrent_by_v2_hash()
    {
        $infoHashV2 = random_bytes(32);
        $torrent = Torrent::factory()->create([
            'info_hash_v2' => $infoHashV2,
            'meta_version' => 2
        ]);
        
        $found = Torrent::byInfoHash($infoHashV2)->first();
        
        $this->assertEquals($torrent->id, $found->id);
    }

    protected function createSampleTorrentV1(): array
    {
        return [
            'info' => [
                'name' => 'test.txt',
                'length' => 1024,
                'piece length' => 32768,
                'pieces' => str_repeat('a', 20), // Sample piece hash
            ]
        ];
    }

    protected function createSampleTorrentV2(): array
    {
        return [
            'info' => [
                'name' => 'test.txt',
                'meta version' => 2,
                'piece length' => 32768,
                'file tree' => [
                    'test.txt' => [
                        'length' => 1024,
                        'pieces root' => str_repeat('b', 32)
                    ]
                ]
            ],
            'piece layers' => [
                str_repeat('b', 32) => str_repeat('c', 32)
            ]
        ];
    }

    protected function createSampleHybridTorrent(): array
    {
        return [
            'info' => [
                'name' => 'test.txt',
                'length' => 1024,
                'meta version' => 2,
                'piece length' => 32768,
                'pieces' => str_repeat('a', 20), // v1 pieces
                'file tree' => [
                    'test.txt' => [
                        'length' => 1024,
                        'pieces root' => str_repeat('b', 32)
                    ]
                ]
            ],
            'piece layers' => [
                str_repeat('b', 32) => str_repeat('c', 32)
            ]
        ];
    }
}