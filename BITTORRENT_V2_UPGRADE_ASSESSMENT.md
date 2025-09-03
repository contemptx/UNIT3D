# BitTorrent v2 Support Assessment for UNIT3D Tracker

## Executive Summary

Your private torrent tracker currently **does not support BitTorrent v2** torrents. The codebase explicitly rejects v2 and hybrid torrents at upload time. This assessment outlines the changes required to add full v2 support.

## Current State Analysis

### 1. Current Implementation
- **BitTorrent v1 Only**: The tracker only supports traditional v1 torrents with SHA-1 info hashes
- **Active Rejection**: The upload validation (`StoreTorrentRequest.php:85-86`) actively blocks v2/hybrid torrents
- **Info Hash Storage**: Uses 20-byte binary field for SHA-1 hashes
- **Basic v2 Detection**: Has rudimentary v2 detection via `Bencode::is_v2_or_hybrid()` checking for 'piece layers'

### 2. Key Components Affected
- **Bencode Parser** (`app/Helpers/Bencode.php`)
- **Torrent Tools** (`app/Helpers/TorrentTools.php`)
- **Database Schema** (torrents, peers, announces tables)
- **Announce Controller** (`app/Http/Controllers/AnnounceController.php`)
- **Upload/Store Logic** (`app/Http/Controllers/TorrentController.php`)
- **External Tracker Service** (`app/Services/Unit3dAnnounce.php`)

## BitTorrent v2 Key Differences

### 1. Hashing Algorithm
- **v1**: SHA-1 (20 bytes)
- **v2**: SHA-256 (32 bytes)
- **Hybrid**: Contains both SHA-1 and SHA-256 hashes

### 2. Torrent Structure
- **Merkle Trees**: v2 uses per-file Merkle trees instead of flat piece lists
- **16 KiB Blocks**: Immediate validation of smaller blocks
- **File Tree**: New 'file tree' dictionary replacing 'files'/'length'
- **Meta Version**: New field indicating torrent version

### 3. Info Hash Calculation
- **v1**: SHA-1 of bencoded 'info' dictionary
- **v2**: SHA-256 of bencoded 'info' dictionary
- **Hybrid**: Two separate info dictionaries and hashes

## Required Changes for v2 Support

### 1. Database Schema Changes

#### A. Torrents Table
```sql
ALTER TABLE torrents 
ADD COLUMN info_hash_v2 BINARY(32) NULL AFTER info_hash,
ADD COLUMN torrent_version TINYINT DEFAULT 1 COMMENT '1=v1, 2=v2, 3=hybrid',
ADD COLUMN pieces_root BINARY(32) NULL COMMENT 'v2 merkle root hash',
ADD INDEX idx_info_hash_v2 (info_hash_v2);
```

#### B. Peers Table
```sql
ALTER TABLE peers
ADD COLUMN is_v2_peer BOOLEAN DEFAULT FALSE,
ADD COLUMN info_hash_version TINYINT DEFAULT 1;
```

#### C. Announces Table
```sql
ALTER TABLE announces
ADD COLUMN info_hash_v2 BINARY(32) NULL,
ADD COLUMN announce_version TINYINT DEFAULT 1;
```

#### D. Unregistered Info Hashes Table
```sql
ALTER TABLE unregistered_info_hashes
ADD COLUMN info_hash_v2 BINARY(32) NULL,
ADD COLUMN hash_version TINYINT DEFAULT 1;
```

### 2. Code Changes

#### A. Bencode Parser Enhancement
```php
// app/Helpers/Bencode.php

// Add v2 info hash calculation
public static function get_infohash_v2($t): ?string
{
    if (!isset($t['info'])) {
        return null;
    }
    return hash('sha256', self::bencode($t['info']), true);
}

// Add hybrid detection
public static function get_torrent_version($t): int
{
    $has_v1 = isset($t['info']['pieces']);
    $has_v2 = isset($t['piece layers']) || isset($t['file tree']);
    
    if ($has_v1 && $has_v2) return 3; // hybrid
    if ($has_v2) return 2; // v2 only
    return 1; // v1 only
}

// Add v2 metadata extraction
public static function get_v2_meta($t): array
{
    if (!isset($t['file tree'])) {
        return [];
    }
    
    // Extract v2 specific metadata
    return [
        'pieces_root' => $t['pieces root'] ?? null,
        'meta_version' => $t['meta version'] ?? 2,
        'file_tree' => $t['file tree']
    ];
}
```

#### B. TorrentTools Updates
```php
// app/Helpers/TorrentTools.php

public static function normalizeTorrent(UploadedFile $torrentFile)
{
    $result = Bencode::bdecode_file($torrentFile->getRealPath());
    $version = Bencode::get_torrent_version($result);
    
    // Handle v2/hybrid specific fields
    if ($version >= 2) {
        // Preserve v2 fields
        $v2_fields = [
            'piece layers' => '',
            'file tree' => '',
            'meta version' => '',
            'pieces root' => ''
        ];
        
        $result = array_intersect_key($result, 
            array_merge($v2_fields, [
                'comment' => '',
                'created by' => '',
                'encoding' => '',
                'info' => '',
            ])
        );
    }
    
    // Rest of normalization...
}
```

#### C. StoreTorrentRequest Validation
```php
// app/Http/Requests/StoreTorrentRequest.php

// Remove the v2 rejection (lines 83-87)
// Add v2 support validation
$version = Bencode::get_torrent_version($decodedTorrent);

if ($version === 2 || $version === 3) {
    // v2 or hybrid torrent
    $info_hash_v1 = $version === 3 ? Bencode::get_infohash($decodedTorrent) : null;
    $info_hash_v2 = Bencode::get_infohash_v2($decodedTorrent);
    
    // Check for duplicates in both v1 and v2 hashes
    $existing = Torrent::withoutGlobalScope(ApprovedScope::class)
        ->where(function($query) use ($info_hash_v1, $info_hash_v2) {
            if ($info_hash_v1) {
                $query->where('info_hash', '=', $info_hash_v1);
            }
            if ($info_hash_v2) {
                $query->orWhere('info_hash_v2', '=', $info_hash_v2);
            }
        })->first();
        
    if ($existing !== null) {
        // Handle duplicate error
    }
}
```

#### D. TorrentController Store Method
```php
// app/Http/Controllers/TorrentController.php

public function store(StoreTorrentRequest $request)
{
    // ... existing code ...
    
    $decodedTorrent = TorrentTools::normalizeTorrent($request->file('torrent'));
    $version = Bencode::get_torrent_version($decodedTorrent);
    
    $torrentData = [
        'mediainfo' => TorrentTools::anonymizeMediainfo($request->filled('mediainfo') ? $request->string('mediainfo') : null),
        'info_hash' => $version !== 2 ? Bencode::get_infohash($decodedTorrent) : null,
        'info_hash_v2' => $version >= 2 ? Bencode::get_infohash_v2($decodedTorrent) : null,
        'torrent_version' => $version,
        'file_name' => $fileName,
        // ... rest of fields
    ];
    
    if ($version >= 2) {
        $v2Meta = Bencode::get_v2_meta($decodedTorrent);
        $torrentData['pieces_root'] = $v2Meta['pieces_root'] ?? null;
    }
    
    $torrent = Torrent::create($torrentData + $request->safe()->except(['torrent']));
    
    // ... rest of method
}
```

#### E. Announce Controller Updates
```php
// app/Http/Controllers/AnnounceController.php

private function checkAnnounceFields(Request $request): AnnounceQueryDTO
{
    // ... existing validation ...
    
    // Check for v2 info_hash parameter (for v2 announces)
    $info_hash_param = $request->query->get('info_hash');
    $is_v2 = false;
    
    // v2 clients may send 32-byte info_hash
    if (strlen($info_hash_param) === 32) {
        $is_v2 = true;
    }
    
    // ... rest of validation
}

private function checkTorrent(string $infoHash, User $user, bool $is_v2 = false): Torrent
{
    $column = $is_v2 ? 'info_hash_v2' : 'info_hash';
    
    $torrent = cache()->remember(
        'announce-torrents:by-'.$column.':'.$infoHash,
        8 * 3600,
        fn () => Torrent::withoutGlobalScope(ApprovedScope::class)
            ->select(['id', 'free', 'doubleup', 'seeders', 'leechers', 'times_completed', 'status', 'torrent_version'])
            ->where($column, '=', $infoHash)
            ->firstOr(fn (): string => '-1')
    );
    
    // ... rest of method
}
```

#### F. External Tracker Service
```php
// app/Services/Unit3dAnnounce.php

public static function addTorrent(Torrent $torrent): bool
{
    $data = [
        'id' => $torrent->id,
        'status' => $torrent->status->value,
        'is_deleted' => false,
        'seeders' => $torrent->seeders,
        'leechers' => $torrent->leechers,
        'times_completed' => $torrent->times_completed,
        'download_factor' => max(0, 100 - $torrent->free),
        'upload_factor' => $torrent->doubleup ? 200 : 100,
        'torrent_version' => $torrent->torrent_version,
    ];
    
    // Add appropriate info hash based on version
    if ($torrent->torrent_version === 1 || $torrent->torrent_version === 3) {
        $data['info_hash'] = bin2hex($torrent->info_hash);
    }
    if ($torrent->torrent_version >= 2) {
        $data['info_hash_v2'] = bin2hex($torrent->info_hash_v2);
    }
    
    return self::put('torrents', $data);
}
```

### 3. Magnet Link Support

Update magnet link generation to support v2:
```php
// Add to torrent model or helper
public function getMagnetLink(): string
{
    $magnet = 'magnet:?';
    
    if ($this->info_hash) {
        $magnet .= 'xt=urn:btih:' . bin2hex($this->info_hash);
    }
    
    if ($this->info_hash_v2) {
        if ($this->info_hash) $magnet .= '&';
        $magnet .= 'xt=urn:btmh:1220' . bin2hex($this->info_hash_v2);
    }
    
    $magnet .= '&dn=' . urlencode($this->name);
    
    // Add trackers
    $magnet .= '&tr=' . urlencode(config('app.url') . '/announce/' . auth()->user()->passkey);
    
    return $magnet;
}
```

### 4. Client Compatibility

Update client whitelist/blacklist to handle v2-capable clients:
- qBittorrent 4.4+ (full v2 support)
- libtorrent 2.0+ based clients
- BiglyBT (hybrid support)
- Deluge 2.1+ (with libtorrent 2.0)

### 5. Migration Strategy

1. **Phase 1**: Database schema updates (non-breaking)
2. **Phase 2**: Code updates to handle v2 torrents (backward compatible)
3. **Phase 3**: Enable v2 uploads (configurable feature flag)
4. **Phase 4**: Update existing tools and scripts
5. **Phase 5**: Full v2 support announcement

## Testing Requirements

1. **Unit Tests**:
   - Bencode v2 parsing
   - Info hash v2 calculation
   - Hybrid torrent handling

2. **Integration Tests**:
   - v2 torrent upload
   - v2 announce/scrape
   - Hybrid torrent peer management

3. **Client Testing**:
   - Test with qBittorrent 4.4+
   - Test with libtorrent 2.0 clients
   - Verify backward compatibility with v1-only clients

## Performance Considerations

1. **Database**: Additional indexes on info_hash_v2 columns
2. **Caching**: Separate cache keys for v1 and v2 info hashes
3. **Storage**: Slightly larger torrent files (v2 metadata)
4. **Announce**: Hybrid torrents may generate 2x announce requests

## Security Considerations

1. **SHA-256**: More secure than SHA-1
2. **Merkle Trees**: Better integrity verification
3. **Padding Files**: v2 eliminates padding file attacks

## Estimated Timeline

- **Database Changes**: 1-2 days
- **Core Code Updates**: 3-5 days
- **Testing**: 2-3 days
- **Documentation**: 1 day
- **Total**: 7-11 days of development

## Recommendations

1. **Start with Hybrid Support**: Allow both v1 and v2 to coexist
2. **Feature Flag**: Use configuration flag to enable/disable v2 support
3. **Gradual Rollout**: Test with small group before full deployment
4. **Client Guidelines**: Provide clear documentation on compatible clients
5. **Monitor Performance**: Track announce rates and database performance

## Conclusion

Adding BitTorrent v2 support to your UNIT3D tracker is feasible but requires significant changes to the database schema, core parsing logic, and announce handling. The implementation should be done in phases to ensure backward compatibility and minimize disruption to existing users.

The main benefits of v2 support include:
- Enhanced security with SHA-256
- Better file integrity verification
- Future-proofing the tracker
- Support for modern BitTorrent clients

The tracker currently blocks v2 torrents, so this is not an urgent security issue but rather a feature enhancement that will become increasingly important as more clients adopt v2.