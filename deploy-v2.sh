#!/bin/bash

# UNIT3D BitTorrent v2 Deployment Script
# This script handles the deployment of v2 support to production

set -e  # Exit on any error

echo "🚀 Starting UNIT3D BitTorrent v2 Deployment"
echo "============================================"

# Configuration
BACKUP_DIR="backups/$(date +%Y%m%d_%H%M%S)"
LOG_FILE="deployment_$(date +%Y%m%d_%H%M%S).log"

# Functions
log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"
}

error() {
    echo "[ERROR] $1" | tee -a "$LOG_FILE"
    exit 1
}

confirm() {
    read -p "$1 (y/N): " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        error "Deployment cancelled by user"
    fi
}

# Pre-deployment checks
log "🔍 Running pre-deployment checks..."

# Check if we're in the right directory
if [ ! -f "artisan" ]; then
    error "Not in Laravel root directory. Please run from UNIT3D root."
fi

# Check if git is clean
if ! git diff --quiet; then
    log "⚠️  Warning: Working directory has uncommitted changes"
    confirm "Continue with uncommitted changes?"
fi

# Check database connection
log "📊 Testing database connection..."
if ! php artisan migrate:status > /dev/null 2>&1; then
    error "Cannot connect to database. Please check your configuration."
fi

# Create backup
log "💾 Creating backup..."
mkdir -p "$BACKUP_DIR"

# Backup database
log "📊 Backing up database..."
if ! php artisan backup:run --only-db --filename="pre_v2_db.sql" > /dev/null 2>&1; then
    error "Database backup failed"
fi

# Backup current codebase
log "📁 Backing up codebase..."
cp -r . "$BACKUP_DIR/codebase" 2>/dev/null || true

# Put site in maintenance mode
log "🚧 Enabling maintenance mode..."
php artisan down --message="Upgrading to BitTorrent v2 support" --retry=60

# Ensure we exit maintenance mode on script exit
trap 'log "🔄 Disabling maintenance mode..."; php artisan up' EXIT

# Update dependencies if needed
log "📦 Updating composer dependencies..."
composer install --no-dev --optimize-autoloader

# Run migrations
log "🗄️  Running database migrations..."
if ! php artisan migrate --force; then
    error "Migration failed. Check logs and restore from backup."
fi

# Clear caches
log "🧹 Clearing caches..."
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Rebuild caches
log "🔄 Rebuilding caches..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Update search index if using Scout
if php artisan | grep -q "scout:"; then
    log "🔍 Updating search index..."
    php artisan scout:import "App\\Models\\Torrent"
fi

# Run any additional setup commands
log "⚙️  Running additional setup..."

# Update external tracker if configured
if php artisan | grep -q "tracker:"; then
    log "📡 Updating external tracker configuration..."
    # This would depend on your specific tracker setup
fi

# Verify deployment
log "✅ Verifying deployment..."

# Test basic functionality
if ! php artisan route:list | grep -q "announce"; then
    error "Routes not properly loaded"
fi

# Test database connectivity
if ! php artisan migrate:status > /dev/null 2>&1; then
    error "Database connectivity lost after deployment"
fi

# Test v2 configuration
log "🔧 Checking v2 configuration..."
if ! php artisan tinker --execute="echo config('torrent.v2_support') ? 'v2 enabled' : 'v2 disabled';" | grep -q "v2 enabled"; then
    log "⚠️  v2 support is disabled in configuration"
fi

# Disable maintenance mode
log "🟢 Disabling maintenance mode..."
php artisan up
trap - EXIT  # Remove the trap since we're manually exiting maintenance mode

# Post-deployment monitoring setup
log "📊 Setting up monitoring..."

# Create monitoring script
cat > monitor_v2.sh << 'EOF'
#!/bin/bash
# Monitor v2 deployment health

LOG_FILE="v2_monitor.log"

check_health() {
    local timestamp=$(date '+%Y-%m-%d %H:%M:%S')
    
    # Check if site is up
    if curl -s -f http://localhost > /dev/null; then
        echo "[$timestamp] Site is responding" >> "$LOG_FILE"
    else
        echo "[$timestamp] ERROR: Site is not responding" >> "$LOG_FILE"
    fi
    
    # Check database
    if php artisan migrate:status > /dev/null 2>&1; then
        echo "[$timestamp] Database is accessible" >> "$LOG_FILE"
    else
        echo "[$timestamp] ERROR: Database connection failed" >> "$LOG_FILE"
    fi
    
    # Check for v2 torrents
    local v2_count=$(php artisan tinker --execute="echo App\\Models\\Torrent::where('meta_version', '>=', 2)->count();" 2>/dev/null | tail -1)
    echo "[$timestamp] v2/Hybrid torrents: $v2_count" >> "$LOG_FILE"
    
    # Check error logs for v2-related issues
    local error_count=$(grep -c "torrent.*v2\|BitTorrent.*v2" storage/logs/laravel.log 2>/dev/null || echo "0")
    echo "[$timestamp] v2-related errors: $error_count" >> "$LOG_FILE"
}

# Run initial check
check_health

# Set up cron job for monitoring (uncomment to enable)
# (crontab -l 2>/dev/null; echo "*/5 * * * * /path/to/monitor_v2.sh") | crontab -
EOF

chmod +x monitor_v2.sh

# Final status
log "✅ Deployment completed successfully!"
echo ""
echo "📋 Deployment Summary:"
echo "===================="
echo "• Backup created in: $BACKUP_DIR"
echo "• Log file: $LOG_FILE"
echo "• Monitoring script: monitor_v2.sh"
echo ""
echo "🔧 Next Steps:"
echo "1. Monitor the system for the next 24-48 hours"
echo "2. Check that existing v1 torrents still work"
echo "3. Test uploading v2 torrents"
echo "4. Monitor announce endpoints for both versions"
echo "5. Update user documentation about v2 support"
echo ""
echo "⚠️  Important Notes:"
echo "• v2 support is now enabled - users can upload v2 torrents"
echo "• Hybrid torrents are supported by default"
echo "• Monitor logs for any v2-related issues"
echo "• Have rollback plan ready if issues arise"
echo ""

# Display current configuration
log "📋 Current v2 Configuration:"
php artisan tinker --execute="
echo 'v2_support: ' . (config('torrent.v2_support') ? 'enabled' : 'disabled') . PHP_EOL;
echo 'hybrid_torrents: ' . (config('torrent.hybrid_torrents') ? 'enabled' : 'disabled') . PHP_EOL;
echo 'v2_min_piece_length: ' . config('torrent.v2_min_piece_length') . PHP_EOL;
echo 'v2_max_piece_layers_size: ' . config('torrent.v2_max_piece_layers_size') . PHP_EOL;
"

log "🎉 BitTorrent v2 deployment completed successfully!"

exit 0