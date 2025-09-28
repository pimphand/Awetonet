<?php

namespace App\Console\Commands;

use App\Services\IpGenerationService;
use Illuminate\Console\Command;

class ManageDuplicateIps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'queue:manage-duplicates
                            {--check : Check for duplicate IPs}
                            {--remove : Remove duplicate IPs}
                            {--dry-run : Run in dry-run mode without making changes}
                            {--validate-range= : Validate IP range (format: start_ip,end_ip,exclude_range_id)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage duplicate IP addresses in queue_ips table';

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
        $check = $this->option('check');
        $remove = $this->option('remove');
        $dryRun = $this->option('dry-run');
        $validateRange = $this->option('validate-range');

        // Validate options
        if (!$check && !$remove && !$validateRange) {
            $this->error('You must specify at least one action: --check, --remove, or --validate-range');
            return 1;
        }

        if ($check && $remove) {
            $this->error('You cannot use both --check and --remove options.');
            return 1;
        }

        try {
            if ($validateRange) {
                return $this->validateIpRange($validateRange);
            } elseif ($check) {
                return $this->checkDuplicates();
            } elseif ($remove) {
                return $this->removeDuplicates($dryRun);
            }
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * Check for duplicate IPs
     */
    private function checkDuplicates(): int
    {
        $this->info('Checking for duplicate IPs...');

        $duplicates = $this->ipGenerationService->checkForDuplicateIps();

        if ($duplicates['total_duplicates'] == 0) {
            $this->info('✅ No duplicate IPs found');
            return 0;
        }

        $this->warn("⚠️  Found {$duplicates['total_duplicates']} duplicate IPs");

        $tableData = [];
        foreach ($duplicates['duplicates'] as $duplicate) {
            $tableData[] = [
                $duplicate['ip'],
                $duplicate['count'],
                implode(', ', $duplicate['ids']),
                implode(', ', $duplicate['range_ids']),
            ];
        }

        $this->table(
            ['IP', 'Count', 'IDs', 'Range IDs'],
            $tableData
        );

        return 1; // Return 1 to indicate duplicates found
    }

    /**
     * Remove duplicate IPs
     */
    private function removeDuplicates(bool $dryRun): int
    {
        $this->info('Removing duplicate IPs...');

        if ($dryRun) {
            $this->warn('Running in DRY-RUN mode - no changes will be made');
        }

        $result = $this->ipGenerationService->removeDuplicateIps($dryRun);

        if ($result['total_removed'] == 0) {
            $this->info('✅ No duplicate IPs to remove');
            return 0;
        }

        $this->info("✅ {$result['total_removed']} duplicate IPs " . ($dryRun ? 'would be' : 'were') . " removed");

        $tableData = [];
        foreach ($result['removed_details'] as $detail) {
            $tableData[] = [
                $detail['ip'],
                $detail['removed_id'],
                $detail['kept_id'],
                $dryRun ? 'Would remove' : 'Removed',
            ];
        }

        $this->table(
            ['IP', 'Removed ID', 'Kept ID', 'Action'],
            $tableData
        );

        return 0;
    }

    /**
     * Validate IP range for overlaps
     */
    private function validateIpRange(string $rangeInput): int
    {
        $this->info('Validating IP range...');

        $parts = explode(',', $rangeInput);
        if (count($parts) < 2) {
            $this->error('Invalid format. Use: start_ip,end_ip,exclude_range_id');
            return 1;
        }

        $startIp = trim($parts[0]);
        $endIp = trim($parts[1]);
        $excludeRangeId = isset($parts[2]) ? (int)trim($parts[2]) : null;

        $result = $this->ipGenerationService->validateIpRange($startIp, $endIp, $excludeRangeId);

        if ($result['valid']) {
            $this->info("✅ IP range {$startIp} - {$endIp} is valid (no overlaps)");
            return 0;
        }

        $this->error("❌ IP range {$startIp} - {$endIp} has overlaps with existing ranges");

        if (!empty($result['overlaps'])) {
            $tableData = [];
            foreach ($result['overlaps'] as $overlap) {
                $tableData[] = [
                    $overlap['range_id'],
                    $overlap['range_name'],
                    $overlap['existing_start'],
                    $overlap['existing_end'],
                ];
            }

            $this->table(
                ['Range ID', 'Range Name', 'Existing Start', 'Existing End'],
                $tableData
            );
        }

        return 1;
    }
}
