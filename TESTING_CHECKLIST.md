# BitTorrent v2 Implementation Testing Checklist

## Pre-Testing Setup
- [ ] Run database migrations
- [ ] Enable v2 support in config (`torrent.v2_support = true`)
- [ ] Enable hybrid support in config (`torrent.hybrid_torrents = true`)
- [ ] Clear all caches (`php artisan cache:clear`)

## Unit Tests
- [ ] Run `php artisan test tests/Feature/TorrentV2Test.php`
- [ ] Run `php artisan test tests/Feature/AnnounceV2Test.php`
- [ ] All tests pass without errors

## Torrent Upload Testing

### v1 Torrent Upload (Backward Compatibility)
- [ ] Upload existing v1 torrent file
- [ ] Verify it's detected as meta_version = 1
- [ ] Verify all existing functionality works
- [ ] Check torrent details page displays correctly
- [ ] Verify download link works
- [ ] Verify magnet link works (if enabled)

### v2 Torrent Upload
- [ ] Upload pure v2 torrent file
- [ ] Verify it's detected as meta_version = 2
- [ ] Verify v2-specific fields are populated (info_hash_v2, piece_layers, etc.)
- [ ] Check v2 badge displays on torrent list
- [ ] Verify file tree structure is parsed correctly
- [ ] Check piece layers are stored properly

### Hybrid Torrent Upload
- [ ] Upload hybrid torrent file
- [ ] Verify it's detected as meta_version = 3
- [ ] Verify both info_hash and info_hash_v2 are populated
- [ ] Check hybrid badge displays correctly
- [ ] Verify both v1 and v2 clients can announce

## Announce Testing

### v1 Client Announces
- [ ] Test v1 client announcing to v1 torrent
- [ ] Test v1 client announcing to hybrid torrent (using v1 hash)
- [ ] Verify peer tracking works correctly
- [ ] Check seeder/leecher counts update

### v2 Client Announces
- [ ] Test v2 client announcing to v2 torrent
- [ ] Test v2 client announcing to hybrid torrent (using v2 hash)
- [ ] Verify longer peer_id is accepted
- [ ] Check hash_version is tracked correctly

### Error Handling
- [ ] Test announce with invalid hash length (should fail)
- [ ] Test announce with unregistered v2 hash
- [ ] Verify unregistered_info_hashes table tracks v2 hashes
- [ ] Check error messages are appropriate

## API Testing

### Torrent API Endpoints
- [ ] GET /api/torrents returns v2 fields
- [ ] Verify meta_version field is included
- [ ] Check is_hybrid and is_v2_compatible flags
- [ ] Test magnet_link and magnet_link_v1 fields
- [ ] Verify JSON structure is valid

### Search and Filtering
- [ ] Test torrent search includes v2 torrents
- [ ] Verify filtering by version works (if implemented)
- [ ] Check sorting works with mixed v1/v2 torrents

## Database Testing

### Data Integrity
- [ ] Verify info_hash field remains 20 bytes for v1
- [ ] Verify info_hash_v2 field is 32 bytes for v2
- [ ] Check meta_version values are correct (1, 2, or 3)
- [ ] Verify piece_layers data is stored correctly
- [ ] Check file_tree_v2 JSON structure

### Performance
- [ ] Test queries with large numbers of torrents
- [ ] Verify indexes are being used effectively
- [ ] Check announce performance with mixed versions
- [ ] Monitor database query times

## User Interface Testing

### Torrent List
- [ ] v2 badges display correctly
- [ ] Hybrid badges show "v1+v2"
- [ ] Pure v2 badges show "v2"
- [ ] Legacy v1 torrents show "v1" or no badge
- [ ] Tooltips explain version differences

### Torrent Details Page
- [ ] Version information is displayed
- [ ] File listings work for all versions
- [ ] Download buttons function correctly
- [ ] Magnet links work for appropriate versions

### Upload Page
- [ ] v2 torrents can be uploaded successfully
- [ ] Validation errors are clear and helpful
- [ ] Progress indicators work during upload
- [ ] Success messages mention detected version

## Client Compatibility Testing

### Test with v1-only Clients
- [ ] qBittorrent (older versions)
- [ ] Transmission
- [ ] Deluge
- [ ] Verify they can download v1 and hybrid torrents
- [ ] Verify they cannot use v2-only torrents

### Test with v2-capable Clients
- [ ] qBittorrent (4.4.0+)
- [ ] BiglyBT
- [ ] libtorrent-based clients
- [ ] Verify they can use all torrent types
- [ ] Test cross-seeding between versions

## Performance Testing

### Load Testing
- [ ] Test with 100+ concurrent announces
- [ ] Mix of v1 and v2 announces
- [ ] Monitor CPU and memory usage
- [ ] Check database connection pool

### Storage Testing
- [ ] Upload large v2 torrents (piece layers can be big)
- [ ] Verify disk space usage is reasonable
- [ ] Test backup and restore procedures

## Security Testing

### Input Validation
- [ ] Test malformed v2 torrent files
- [ ] Verify oversized piece layers are rejected
- [ ] Test invalid piece lengths
- [ ] Check SQL injection resistance

### Access Control
- [ ] Verify user permissions work for v2 torrents
- [ ] Test private torrent functionality
- [ ] Check passkey validation

## Migration Testing

### Existing Data
- [ ] Verify existing v1 torrents are unaffected
- [ ] Check that old announces still work
- [ ] Verify user statistics are preserved
- [ ] Test that peer history is maintained

### Rollback Testing
- [ ] Test migration rollback procedures
- [ ] Verify data integrity after rollback
- [ ] Check that system remains functional

## Configuration Testing

### Feature Flags
- [ ] Test with v2_support disabled (should reject v2 torrents)
- [ ] Test with hybrid_torrents disabled (should reject hybrid)
- [ ] Verify configuration changes take effect immediately

### Limits and Validation
- [ ] Test v2_min_piece_length enforcement
- [ ] Test v2_max_piece_layers_size limit
- [ ] Verify configuration validation

## Monitoring and Logging

### Error Logging
- [ ] Check logs for v2-related errors
- [ ] Verify error rates are acceptable
- [ ] Test log rotation and cleanup

### Metrics
- [ ] Monitor v1 vs v2 torrent ratios
- [ ] Track announce success rates by version
- [ ] Monitor performance metrics

## Documentation

### User Documentation
- [ ] Update help pages for v2 support
- [ ] Create migration guide for users
- [ ] Document client compatibility

### Technical Documentation
- [ ] Update API documentation
- [ ] Document configuration options
- [ ] Create troubleshooting guide

## Sign-off Criteria

All items in this checklist must be completed and verified before deploying to production:

- [ ] All automated tests pass
- [ ] Manual testing completed successfully
- [ ] Performance benchmarks meet requirements
- [ ] Security review completed
- [ ] Documentation updated
- [ ] Rollback procedures tested
- [ ] Team approval obtained

**Date Completed**: ___________  
**Tested By**: ___________  
**Approved By**: ___________