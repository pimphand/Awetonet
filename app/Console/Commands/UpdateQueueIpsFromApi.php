<?php

namespace App\Console\Commands;

use App\Models\QueueIp;
use App\Services\AwetonetApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UpdateQueueIpsFromApi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'queue-ips:update-from-api
                            {--dry-run : Run without making actual changes}
                            {--force : Force update even if recently synced}
                            {--ip= : Update specific IP only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update queue_ips table with data from Awetonet API';

    protected AwetonetApiService $apiService;

    public function __construct(AwetonetApiService $apiService)
    {
        parent::__construct();
        $this->apiService = $apiService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting queue_ips update from Awetonet API...');

        // Check API availability
        if (!$this->apiService->isApiAvailable()) {
            $this->error('Awetonet API is not available');
            return Command::FAILURE;
        }

        // Fetch VM data from API
        $vmData = $this->apiService->fetchVmData();
        if (!$vmData) {
            $this->error('Failed to fetch VM data from API');
            return Command::FAILURE;
        }

        $this->info('Fetched ' . count($vmData) . ' VM records from API');

        $specificIp = $this->option('ip');
        $isDryRun = $this->option('dry-run');
        $force = $this->option('force');

        if ($isDryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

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

                $result = $this->updateQueueIp($vm, $isDryRun, $force);
                $stats[$result]++;
            }

            if (!$isDryRun) {
                DB::commit();
                $this->info('Transaction committed successfully');
            } else {
                DB::rollBack();
                $this->info('Transaction rolled back (dry run)');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Transaction rolled back due to error: ' . $e->getMessage());
            Log::error('Queue IPs update failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return Command::FAILURE;
        }

        // Display results
        $this->displayResults($stats);

        return Command::SUCCESS;
    }

    /**
     * Update a single QueueIp record
     */
    private function updateQueueIp(array $vmData, bool $isDryRun, bool $force): string
    {
        try {
            $ip = $vmData['ip'];

            // Find existing record by IP
            $queueIp = QueueIp::where('ip', $ip)->first();

            if (!$queueIp) {
                if ($isDryRun) {
                    $this->line("Would create new record for IP: {$ip}");
                    return 'created';
                }

                // Create new record
                $queueIp = new QueueIp();
                $queueIp->ip = $ip;
                $queueIp->save();
            }

            // Check if recently synced (unless force is used)
            if (!$force && $queueIp->isRecentlySynced()) {
                $this->line("Skipping IP {$ip} - recently synced");
                return 'skipped';
            }

            if ($isDryRun) {
                $this->line("Would update IP: {$ip} with VM data: " . json_encode($vmData));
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

            $this->line("Updated IP: {$ip} - Node: {$vmData['node']}, Name: {$vmData['name']}, Status: {$vmData['status']}");
            return 'updated';
        } catch (\Exception $e) {
            $this->error("Error updating IP {$ip}: " . $e->getMessage());
            Log::error("Error updating QueueIp for IP {$ip}", [
                'vm_data' => $vmData,
                'error' => $e->getMessage()
            ]);
            return 'errors';
        }
    }

    /**
     * Display update results
     */
    private function displayResults(array $stats): void
    {
        $this->newLine();
        $this->info('Update Results:');
        $this->table(
            ['Action', 'Count'],
            [
                ['Updated', $stats['updated']],
                ['Created', $stats['created']],
                ['Skipped', $stats['skipped']],
                ['Errors', $stats['errors']],
            ]
        );

        if ($stats['errors'] > 0) {
            $this->warn("There were {$stats['errors']} errors during the update process. Check the logs for details.");
        }
    }
}
