<?php

namespace App\Console\Commands;

use App\Services\IpGenerationService;
use App\Models\QueueIpRange;
use Illuminate\Console\Command;

class GenerateQueueIps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'queue:generate-ips
                            {--range= : Generate IPs for a specific range ID}
                            {--all : Generate IPs for all active ranges}
                            {--clear : Clear existing IPs before generating new ones}
                            {--stats : Show statistics after generation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate IP addresses from queue IP ranges';

    protected IpGenerationService $ipGenerationService;

    public function __construct(IpGenerationService $ipGenerationService)
    {
        parent::__construct();
        $this->ipGenerationService = $ipGenerationService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $rangeId = $this->option('range');
        $generateAll = $this->option('all');
        $clearExisting = $this->option('clear');
        $showStats = $this->option('stats');

        // Validate options
        if (!$rangeId && !$generateAll) {
            $this->error('You must specify either --range=ID or --all option.');
            return 1;
        }

        if ($rangeId && $generateAll) {
            $this->error('You cannot specify both --range and --all options.');
            return 1;
        }

        try {
            if ($rangeId) {
                return $this->generateForSpecificRange($rangeId, $clearExisting, $showStats);
            } else {
                return $this->generateForAllRanges($clearExisting, $showStats);
            }
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Generate IPs for a specific range
     */
    private function generateForSpecificRange(int $rangeId, bool $clearExisting, bool $showStats): int
    {
        $this->info("Generating IPs for range ID: {$rangeId}");

        // Check if range exists
        $range = QueueIpRange::find($rangeId);
        if (!$range) {
            $this->error("Range with ID {$rangeId} not found.");
            return 1;
        }

        $this->info("Range: {$range->queue_name} ({$range->start_ip} - {$range->end_ip})");

        if ($clearExisting) {
            $this->warn('Clearing existing IPs...');
        }

        $result = $this->ipGenerationService->generateIpsForRange($rangeId, $clearExisting);

        $this->info("✅ Successfully generated {$result['total_generated']} IP addresses");
        $this->table(
            ['Range ID', 'Range Name', 'Start IP', 'End IP', 'Total Generated'],
            [[
                $result['range_id'],
                $result['range_name'],
                $result['start_ip'],
                $result['end_ip'],
                $result['total_generated']
            ]]
        );

        if ($showStats) {
            $this->showStatistics($rangeId);
        }

        return 0;
    }

    /**
     * Generate IPs for all active ranges
     */
    private function generateForAllRanges(bool $clearExisting, bool $showStats): int
    {
        $this->info('Generating IPs for all active ranges...');

        if ($clearExisting) {
            $this->warn('Clearing existing IPs for all ranges...');
        }

        $results = $this->ipGenerationService->generateIpsForAllRanges($clearExisting);

        $successCount = 0;
        $errorCount = 0;
        $tableData = [];

        foreach ($results as $result) {
            if (isset($result['error'])) {
                $errorCount++;
                $tableData[] = [
                    $result['range_id'],
                    $result['range_name'] ?? 'Unknown',
                    '❌ Error',
                    $result['error'],
                    0
                ];
            } else {
                $successCount++;
                $tableData[] = [
                    $result['range_id'],
                    $result['range_name'],
                    '✅ Success',
                    $result['start_ip'] . ' - ' . $result['end_ip'],
                    $result['total_generated']
                ];
            }
        }

        $this->info("✅ Successfully generated IPs for {$successCount} ranges");
        if ($errorCount > 0) {
            $this->warn("❌ Failed to generate IPs for {$errorCount} ranges");
        }

        $this->table(
            ['Range ID', 'Range Name', 'Status', 'IP Range', 'Generated'],
            $tableData
        );

        if ($showStats && $successCount > 0) {
            $this->showAllStatistics($results);
        }

        return $errorCount > 0 ? 1 : 0;
    }

    /**
     * Show statistics for a specific range
     */
    private function showStatistics(int $rangeId): void
    {
        $this->info("\n📊 IP Statistics:");

        $stats = $this->ipGenerationService->getIpStatistics($rangeId);

        $this->table(
            ['Metric', 'Value'],
            [
                ['Total IPs', $stats['total_ips']],
                ['Available IPs', $stats['available_ips']],
                ['Assigned IPs', $stats['assigned_ips']],
                ['Utilization %', $stats['utilization_percentage'] . '%'],
            ]
        );
    }

    /**
     * Show statistics for all ranges
     */
    private function showAllStatistics(array $results): void
    {
        $this->info("\n📊 IP Statistics for all ranges:");

        $tableData = [];
        foreach ($results as $result) {
            if (!isset($result['error'])) {
                $stats = $this->ipGenerationService->getIpStatistics($result['range_id']);
                $tableData[] = [
                    $stats['range_name'],
                    $stats['total_ips'],
                    $stats['available_ips'],
                    $stats['assigned_ips'],
                    $stats['utilization_percentage'] . '%'
                ];
            }
        }

        if (!empty($tableData)) {
            $this->table(
                ['Range Name', 'Total IPs', 'Available', 'Assigned', 'Utilization'],
                $tableData
            );
        }
    }
}
