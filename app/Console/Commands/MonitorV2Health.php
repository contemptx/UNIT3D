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

namespace App\Console\Commands;

use App\Models\Torrent;
use App\Models\UnregisteredInfoHash;
use App\Models\Peer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class MonitorV2Health extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'monitor:v2-health {--json : Output in JSON format}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor BitTorrent v2 implementation health and statistics';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $stats = $this->gatherStats();
        $health = $this->checkHealth();
        
        if ($this->option('json')) {
            $this->line(json_encode([
                'timestamp' => now()->toISOString(),
                'stats' => $stats,
                'health' => $health
            ], JSON_PRETTY_PRINT));
        } else {
            $this->displayStats($stats, $health);
        }
        
        // Store stats in cache for dashboard
        Cache::put('v2_health_stats', [
            'timestamp' => now(),
            'stats' => $stats,
            'health' => $health
        ], 300); // 5 minutes
        
        return Command::SUCCESS;
    }

    private function gatherStats(): array
    {
        return [
            'torrents' => [
                'total' => Torrent::count(),
                'v1' => Torrent::where('meta_version', 1)->count(),
                'v2' => Torrent::where('meta_version', 2)->count(),
                'hybrid' => Torrent::where('meta_version', 3)->count(),
                'v2_percentage' => $this->calculatePercentage(
                    Torrent::where('meta_version', '>=', 2)->count(),
                    Torrent::count()
                ),
            ],
            'announces' => [
                'v1_peers' => Peer::where('hash_version', 1)->count(),
                'v2_peers' => Peer::where('hash_version', 2)->count(),
                'total_peers' => Peer::count(),
            ],
            'unregistered' => [
                'v1_hashes' => UnregisteredInfoHash::where('hash_version', 1)->count(),
                'v2_hashes' => UnregisteredInfoHash::where('hash_version', 2)->count(),
                'recent_v2' => UnregisteredInfoHash::where('hash_version', 2)
                    ->where('created_at', '>', now()->subHours(24))
                    ->count(),
            ],
            'recent_uploads' => [
                'last_24h_total' => Torrent::where('created_at', '>', now()->subHours(24))->count(),
                'last_24h_v2' => Torrent::where('meta_version', '>=', 2)
                    ->where('created_at', '>', now()->subHours(24))
                    ->count(),
            ],
            'database' => [
                'avg_piece_layers_size' => DB::table('torrents')
                    ->whereNotNull('piece_layers')
                    ->avg(DB::raw('LENGTH(piece_layers)')),
                'largest_piece_layers' => DB::table('torrents')
                    ->whereNotNull('piece_layers')
                    ->max(DB::raw('LENGTH(piece_layers)')),
            ]
        ];
    }

    private function checkHealth(): array
    {
        $issues = [];
        $warnings = [];
        
        // Check configuration
        if (!config('torrent.v2_support')) {
            $issues[] = 'v2 support is disabled in configuration';
        }
        
        // Check for v2 torrents with missing data
        $v2WithoutHash = Torrent::where('meta_version', '>=', 2)
            ->whereNull('info_hash_v2')
            ->count();
        
        if ($v2WithoutHash > 0) {
            $issues[] = "{$v2WithoutHash} v2 torrents missing info_hash_v2";
        }
        
        // Check for oversized piece layers
        $maxSize = config('torrent.v2_max_piece_layers_size', 10485760);
        $oversized = DB::table('torrents')
            ->whereNotNull('piece_layers')
            ->where(DB::raw('LENGTH(piece_layers)'), '>', $maxSize)
            ->count();
            
        if ($oversized > 0) {
            $warnings[] = "{$oversized} torrents have oversized piece layers";
        }
        
        // Check recent error rates
        $recentErrors = $this->checkRecentErrors();
        if ($recentErrors > 10) {
            $warnings[] = "{$recentErrors} v2-related errors in last hour";
        }
        
        // Check database indexes
        if (!$this->checkIndexes()) {
            $issues[] = 'Missing database indexes for v2 fields';
        }
        
        return [
            'status' => empty($issues) ? (empty($warnings) ? 'healthy' : 'warning') : 'error',
            'issues' => $issues,
            'warnings' => $warnings,
        ];
    }

    private function checkRecentErrors(): int
    {
        // This would need to be implemented based on your logging system
        // For now, return 0 as placeholder
        return 0;
    }

    private function checkIndexes(): bool
    {
        try {
            // Check if v2 indexes exist
            $indexes = DB::select("SHOW INDEX FROM torrents WHERE Key_name IN ('idx_info_hash_v2', 'idx_meta_version')");
            return count($indexes) >= 2;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function calculatePercentage(int $part, int $total): float
    {
        return $total > 0 ? round(($part / $total) * 100, 2) : 0.0;
    }

    private function displayStats(array $stats, array $health): void
    {
        $this->info('BitTorrent v2 Health Monitor');
        $this->info('===========================');
        $this->line('Timestamp: ' . now()->toDateTimeString());
        $this->newLine();
        
        // Health Status
        $statusColor = match($health['status']) {
            'healthy' => 'green',
            'warning' => 'yellow',
            'error' => 'red',
        };
        
        $this->line("Health Status: <fg={$statusColor}>" . strtoupper($health['status']) . '</fg>');
        
        if (!empty($health['issues'])) {
            $this->error('Issues:');
            foreach ($health['issues'] as $issue) {
                $this->line("  • {$issue}");
            }
        }
        
        if (!empty($health['warnings'])) {
            $this->warn('Warnings:');
            foreach ($health['warnings'] as $warning) {
                $this->line("  • {$warning}");
            }
        }
        
        $this->newLine();
        
        // Torrent Statistics
        $this->info('Torrent Statistics:');
        $this->table(
            ['Type', 'Count', 'Percentage'],
            [
                ['Total', $stats['torrents']['total'], '100%'],
                ['v1', $stats['torrents']['v1'], $this->calculatePercentage($stats['torrents']['v1'], $stats['torrents']['total']) . '%'],
                ['v2', $stats['torrents']['v2'], $this->calculatePercentage($stats['torrents']['v2'], $stats['torrents']['total']) . '%'],
                ['Hybrid', $stats['torrents']['hybrid'], $this->calculatePercentage($stats['torrents']['hybrid'], $stats['torrents']['total']) . '%'],
            ]
        );
        
        // Peer Statistics
        $this->info('Active Peers:');
        $this->table(
            ['Version', 'Count'],
            [
                ['v1 Peers', $stats['announces']['v1_peers']],
                ['v2 Peers', $stats['announces']['v2_peers']],
                ['Total', $stats['announces']['total_peers']],
            ]
        );
        
        // Recent Activity
        $this->info('Recent Activity (24h):');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Uploads', $stats['recent_uploads']['last_24h_total']],
                ['v2/Hybrid Uploads', $stats['recent_uploads']['last_24h_v2']],
                ['Unregistered v2 Hashes', $stats['unregistered']['recent_v2']],
            ]
        );
        
        // Database Statistics
        if ($stats['database']['avg_piece_layers_size']) {
            $this->info('Database Statistics:');
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Avg Piece Layers Size', $this->formatBytes($stats['database']['avg_piece_layers_size'])],
                    ['Largest Piece Layers', $this->formatBytes($stats['database']['largest_piece_layers'])],
                ]
            );
        }
    }

    private function formatBytes(float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $power = floor(log($bytes) / log(1024));
        return round($bytes / pow(1024, $power), 2) . ' ' . $units[$power];
    }
}