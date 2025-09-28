<?php

/**
 * Script to update queue_ips table with data from Awetonet API
 *
 * Usage:
 * php scripts/update_queue_ips.php [--dry-run] [--ip=10.130.0.25]
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\QueueIp;
use App\Services\AwetonetApiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// Bootstrap Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Parse command line arguments
$options = getopt('', ['dry-run', 'ip:', 'force', 'help']);

if (isset($options['help'])) {
    echo "Usage: php scripts/update_queue_ips.php [options]\n";
    echo "Options:\n";
    echo "  --dry-run    Run without making actual changes\n";
    echo "  --ip=IP      Update specific IP only\n";
    echo "  --force      Force update even if recently synced\n";
    echo "  --help       Show this help message\n";
    exit(0);
}

$isDryRun = isset($options['dry-run']);
$specificIp = $options['ip'] ?? null;
$force = isset($options['force']);

echo "Starting queue_ips update from Awetonet API...\n";

if ($isDryRun) {
    echo "DRY RUN MODE - No changes will be made\n";
}

// Initialize API service
$apiService = new AwetonetApiService();

// Check API availability
if (!$apiService->isApiAvailable()) {
    echo "ERROR: Awetonet API is not available\n";
    exit(1);
}

// Fetch VM data from API
$vmData = $apiService->fetchVmData();
if (!$vmData) {
    echo "ERROR: Failed to fetch VM data from API\n";
    exit(1);
}

echo "Fetched " . count($vmData) . " VM records from API\n";

$stats = [
    'updated' => 0,
    'created' => 0,
    'skipped' => 0,
    'errors' => 0
];

DB::beginTransaction();
try {
    foreach ($vmData as $vm) {
        // Skip if specific IP is requested and this doesn't match
        if ($specificIp && $vm['ip'] !== $specificIp) {
            continue;
        }

        $result = updateQueueIp($vm, $isDryRun, $force);
        $stats[$result]++;
    }

    if (!$isDryRun) {
        DB::commit();
        echo "Transaction committed successfully\n";
    } else {
        DB::rollBack();
        echo "Transaction rolled back (dry run)\n";
    }
} catch (Exception $e) {
    DB::rollBack();
    echo "ERROR: Transaction rolled back due to error: " . $e->getMessage() . "\n";
    Log::error('Queue IPs update failed', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    exit(1);
}

// Display results
echo "\nUpdate Results:\n";
echo "Updated: " . $stats['updated'] . "\n";
echo "Created: " . $stats['created'] . "\n";
echo "Skipped: " . $stats['skipped'] . "\n";
echo "Errors: " . $stats['errors'] . "\n";

if ($stats['errors'] > 0) {
    echo "WARNING: There were {$stats['errors']} errors during the update process. Check the logs for details.\n";
}

/**
 * Update a single QueueIp record
 */
function updateQueueIp(array $vmData, bool $isDryRun, bool $force): string
{
    try {
        $ip = $vmData['ip'];

        // Find existing record by IP
        $queueIp = QueueIp::where('ip', $ip)->first();

        if (!$queueIp) {
            if ($isDryRun) {
                echo "Would create new record for IP: {$ip}\n";
                return 'created';
            }

            // Create new record
            $queueIp = new QueueIp();
            $queueIp->ip = $ip;
            $queueIp->save();
        }

        // Check if recently synced (unless force is used)
        if (!$force && $queueIp->isRecentlySynced()) {
            echo "Skipping IP {$ip} - recently synced\n";
            return 'skipped';
        }

        if ($isDryRun) {
            echo "Would update IP: {$ip} with VM data: " . json_encode($vmData) . "\n";
            return 'updated';
        }

        // Update the record
        $queueIp->update([
            'node' => $vmData['node'] ?? null,
            'name' => $vmData['name'] ?? null,
            'status' => $vmData['status'] ?? null,
            'vm_id' => $vmData['vmid'] ?? null,
        ]);

        // Mark as VM active if status is running
        if (($vmData['status'] ?? '') === 'running') {
            $queueIp->markAsVmActive($vmData);
        } else {
            $queueIp->markAsVmInactive();
        }

        echo "Updated IP: {$ip} - Node: {$vmData['node']}, Name: {$vmData['name']}, Status: {$vmData['status']}\n";
        return 'updated';
    } catch (Exception $e) {
        echo "ERROR updating IP {$ip}: " . $e->getMessage() . "\n";
        Log::error("Error updating QueueIp for IP {$ip}", [
            'vm_data' => $vmData,
            'error' => $e->getMessage()
        ]);
        return 'errors';
    }
}
