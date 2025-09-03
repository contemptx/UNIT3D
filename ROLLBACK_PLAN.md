# BitTorrent v2 Rollback Plan

## Overview
This document outlines the procedure to rollback the BitTorrent v2 implementation if critical issues are discovered in production.

## When to Rollback
Consider rollback if any of these critical issues occur:
- Existing v1 torrents stop working
- Announce endpoint becomes unstable
- Database performance degrades significantly
- Data corruption is detected
- Security vulnerabilities are discovered

## Rollback Procedures

### Immediate Emergency Rollback (< 5 minutes)

If the site is completely broken:

1. **Enable Maintenance Mode**
   ```bash
   php artisan down --message="Emergency maintenance in progress"
   ```

2. **Revert Code Changes**
   ```bash
   git reset --hard HEAD~1  # Or specific commit hash
   composer install --no-dev --optimize-autoloader
   ```

3. **Clear Caches**
   ```bash
   php artisan cache:clear
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   ```

4. **Disable Maintenance Mode**
   ```bash
   php artisan up
   ```

### Full Database Rollback (15-30 minutes)

If database changes need to be reverted:

1. **Enable Maintenance Mode**
   ```bash
   php artisan down --message="Database rollback in progress"
   ```

2. **Backup Current State**
   ```bash
   php artisan backup:run --only-db --filename="pre_rollback_$(date +%Y%m%d_%H%M%S).sql"
   ```

3. **Rollback Migrations**
   ```bash
   # Rollback v2 migrations specifically
   php artisan migrate:rollback --step=2  # Adjust based on number of v2 migrations
   ```

4. **Restore Pre-v2 Database (if needed)**
   ```bash
   # Restore from backup created during deployment
   mysql -u username -p database_name < backups/pre_v2_db.sql
   ```

5. **Revert Code**
   ```bash
   git reset --hard [PRE_V2_COMMIT_HASH]
   composer install --no-dev --optimize-autoloader
   ```

6. **Clear and Rebuild Caches**
   ```bash
   php artisan cache:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

7. **Verify System Health**
   ```bash
   php artisan migrate:status
   php artisan queue:work --once  # Test job processing
   ```

8. **Disable Maintenance Mode**
   ```bash
   php artisan up
   ```

### Partial Rollback (Disable v2 Features)

If v2 features are causing issues but core functionality works:

1. **Disable v2 Support in Config**
   ```bash
   # Edit config/torrent.php or use environment variables
   sed -i "s/'v2_support' => true/'v2_support' => false/" config/torrent.php
   sed -i "s/'hybrid_torrents' => true/'hybrid_torrents' => false/" config/torrent.php
   ```

2. **Clear Configuration Cache**
   ```bash
   php artisan config:clear
   php artisan config:cache
   ```

3. **Update Existing v2 Torrents (Optional)**
   ```bash
   # Mark v2 torrents as disabled or convert to v1-only
   php artisan tinker --execute="
   App\Models\Torrent::where('meta_version', '>=', 2)->update(['status' => 'rejected']);
   "
   ```

## Post-Rollback Verification

After any rollback, verify these critical functions:

### 1. Core Functionality
- [ ] Site loads without errors
- [ ] User authentication works
- [ ] Torrent browsing works
- [ ] Search functionality works

### 2. Torrent Operations
- [ ] Existing v1 torrents display correctly
- [ ] Torrent downloads work
- [ ] Magnet links work (if enabled)
- [ ] File listings display properly

### 3. Announce Endpoint
- [ ] v1 clients can announce successfully
- [ ] Peer tracking works correctly
- [ ] Seeder/leecher counts update
- [ ] No tracker errors in logs

### 4. Database Integrity
- [ ] No data corruption detected
- [ ] All relationships intact
- [ ] Query performance acceptable
- [ ] No orphaned records

### 5. Performance
- [ ] Page load times normal
- [ ] Database queries efficient
- [ ] Memory usage stable
- [ ] CPU usage normal

## Data Recovery

### Recovering v2 Torrent Data
If rollback was due to bugs but v2 data needs to be preserved:

1. **Export v2 Torrent Metadata**
   ```sql
   SELECT id, name, info_hash_v2, meta_version, piece_layers, file_tree_v2
   FROM torrents 
   WHERE meta_version >= 2;
   ```

2. **Store in Temporary Table**
   ```sql
   CREATE TABLE torrents_v2_backup AS 
   SELECT * FROM torrents WHERE meta_version >= 2;
   ```

3. **After Fix Implementation**
   ```sql
   INSERT INTO torrents_v2_restored 
   SELECT * FROM torrents_v2_backup;
   ```

### Recovering User Data
Ensure user statistics and history are preserved:

1. **Verify User Statistics**
   ```sql
   SELECT COUNT(*) FROM history WHERE torrent_id IN 
   (SELECT id FROM torrents WHERE meta_version >= 2);
   ```

2. **Backup User Relations**
   ```sql
   CREATE TABLE user_torrent_backup AS
   SELECT * FROM history h
   JOIN torrents t ON h.torrent_id = t.id
   WHERE t.meta_version >= 2;
   ```

## Communication Plan

### Internal Team
1. **Immediate Notification**
   - Alert development team
   - Notify system administrators
   - Update status page

2. **Progress Updates**
   - Send updates every 15 minutes during rollback
   - Document actions taken
   - Estimate completion time

### User Communication
1. **Maintenance Page**
   - Clear explanation of maintenance
   - Estimated downtime
   - Contact information

2. **Post-Rollback Announcement**
   - Explain what happened
   - What was fixed
   - Any user actions needed

## Prevention Measures

### Pre-Deployment
- [ ] Complete testing checklist
- [ ] Staging environment validation
- [ ] Performance benchmarking
- [ ] Database backup verification

### Monitoring Setup
- [ ] Error rate monitoring
- [ ] Performance monitoring
- [ ] Database monitoring
- [ ] User experience monitoring

### Gradual Rollout
Consider implementing v2 support gradually:
1. Enable for staff/beta users first
2. Monitor for 24-48 hours
3. Enable for all users if stable
4. Monitor for additional 48 hours

## Emergency Contacts

**Development Team:**
- Primary Developer: [contact info]
- Database Administrator: [contact info]
- System Administrator: [contact info]

**Escalation:**
- Technical Lead: [contact info]
- Project Manager: [contact info]

## Rollback Success Criteria

The rollback is considered successful when:
- [ ] Site is fully functional
- [ ] All existing torrents work
- [ ] Announce endpoint is stable
- [ ] No data loss detected
- [ ] Performance is acceptable
- [ ] Error rates are normal
- [ ] User feedback is positive

## Documentation Updates

After rollback:
1. Update deployment documentation
2. Document lessons learned
3. Update testing procedures
4. Review rollback procedures
5. Plan for re-implementation

---

**Last Updated:** [Date]  
**Version:** 1.0  
**Approved By:** [Name]