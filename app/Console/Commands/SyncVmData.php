<?php

namespace App\Console\Commands;

use App\Services\VmSyncService;
use Illuminate\Console\Command;

class SyncVmData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'queue:sync-vm-data
                            {--ip= : Sync specific IP address}
                            {--dry-run : Run in dry-run mode without making changes}
                            {--check-only : Only check IP usage without syncing}
                            {--comparison : Show comparison between database and VM data}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync IP addresses with VM data from external API';

    protected VmSyncService $vmSyncService;

    public function __construct(VmSyncService $vmSyncService)
    {
        parent::__construct();
        $this->vmSyncService = $vmSyncService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $ip = $this->option('ip');
        $dryRun = $this->option('dry-run');
        $checkOnly = $this->option('check-only');
        $showComparison = $this->option('comparison');

        // Validate options
        if ($ip && ($checkOnly || $showComparison)) {
            $this->error('You cannot use --ip with --check-only or --comparison options.');
            return 1;
        }

        if ($checkOnly && $showComparison) {
            $this->error('You cannot use both --check-only and --comparison options.');
            return 1;
        }

        try {
            if ($showComparison) {
                return $this->showComparison();
            } elseif ($checkOnly) {
                return $this->checkAllIps();
            } elseif ($ip) {
                return $this->syncSpecificIp($ip, $dryRun);
            } else {
                return $this->syncAllIps($dryRun);
            }
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Sync all IPs with VM data
     */
    private function syncAllIps(bool $dryRun): int
    {
        $this->info('Syncing all IPs with VM data...');

        if ($dryRun) {
            $this->warn('Running in DRY-RUN mode - no changes will be made');
        }

        $result = $this->vmSyncService->syncIpWithVmData($dryRun);

        $this->info("✅ Sync completed successfully");
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total VMs', $result['total_vms']],
                ['Updated IPs', $result['updated_ips']],
                ['Flagged Active', $result['flagged_active']],
                ['Flagged Inactive', $result['flagged_inactive']],
                ['New IPs (not in database)', $result['new_ips']],
                ['Dry Run', $dryRun ? 'Yes' : 'No'],
            ]
        );

        if ($result['updated_ips'] > 0) {
            $this->info("\n📋 Updated IPs:");
            $this->table(
                ['IP', 'Range ID', 'Old VM ID', 'New VM ID', 'Node', 'Name', 'Status'],
                array_map(function ($detail) {
                    return [
                        $detail['ip'],
                        $detail['range_id'],
                        $detail['old_data']['vm_id'] ?? 'null',
                        $detail['new_data']['vmid'] ?? 'null',
                        $detail['new_data']['node'] ?? 'null',
                        $detail['new_data']['name'] ?? 'null',
                        $detail['new_data']['status'] ?? 'null',
                    ];
                }, $result['details']['updated_ips'])
            );
        }

        if ($result['flagged_active'] > 0) {
            $this->info("\n🟢 Flagged as Active:");
            $this->table(
                ['IP', 'Range ID', 'VM ID', 'Node', 'Name', 'Status'],
                array_map(function ($detail) {
                    return [
                        $detail['ip'],
                        $detail['range_id'],
                        $detail['vm_data']['vmid'] ?? 'null',
                        $detail['vm_data']['node'] ?? 'null',
                        $detail['vm_data']['name'] ?? 'null',
                        $detail['vm_data']['status'] ?? 'null',
                    ];
                }, $result['details']['flagged_active'])
            );
        }

        if ($result['flagged_inactive'] > 0) {
            $this->info("\n🔴 Flagged as Inactive:");
            $this->table(
                ['IP', 'Range ID', 'Old VM ID', 'Old Node', 'Old Name', 'Old Status'],
                array_map(function ($detail) {
                    return [
                        $detail['ip'],
                        $detail['range_id'],
                        $detail['old_vm_data']['vm_id'] ?? 'null',
                        $detail['old_vm_data']['node'] ?? 'null',
                        $detail['old_vm_data']['name'] ?? 'null',
                        $detail['old_vm_data']['status'] ?? 'null',
                    ];
                }, $result['details']['flagged_inactive'])
            );
        }

        if ($result['new_ips'] > 0) {
            $this->warn("\n⚠️  IPs used by VMs but not in database:");
            $this->table(
                ['IP', 'VM ID', 'Node', 'Name', 'Status'],
                array_map(function ($detail) {
                    return [
                        $detail['ip'],
                        $detail['vm_data']['vmid'] ?? 'null',
                        $detail['vm_data']['node'] ?? 'null',
                        $detail['vm_data']['name'] ?? 'null',
                        $detail['vm_data']['status'] ?? 'null',
                    ];
                }, $result['details']['new_ips'])
            );
        }

        return 0;
    }

    /**
     * Sync specific IP with VM data
     */
    private function syncSpecificIp(string $ip, bool $dryRun): int
    {
        $this->info("Syncing IP: {$ip}");

        if ($dryRun) {
            $this->warn('Running in DRY-RUN mode - no changes will be made');
        }

        $result = $this->vmSyncService->updateSpecificIp($ip, $dryRun);

        if ($result['updated']) {
            $this->info("✅ {$result['message']}");

            if ($result['vm_data']) {
                $this->table(
                    ['Property', 'Value'],
                    [
                        ['IP', $result['ip']],
                        ['Range ID', $result['range_id'] ?? 'N/A'],
                        ['VM ID', $result['vm_data']['vmid'] ?? 'null'],
                        ['Node', $result['vm_data']['node'] ?? 'null'],
                        ['Name', $result['vm_data']['name'] ?? 'null'],
                        ['Status', $result['vm_data']['status'] ?? 'null'],
                    ]
                );
            }
        } else {
            $this->warn("⚠️  {$result['message']}");

            if ($result['vm_data']) {
                $this->info("VM Data found:");
                $this->table(
                    ['Property', 'Value'],
                    [
                        ['VM ID', $result['vm_data']['vmid'] ?? 'null'],
                        ['Node', $result['vm_data']['node'] ?? 'null'],
                        ['Name', $result['vm_data']['name'] ?? 'null'],
                        ['Status', $result['vm_data']['status'] ?? 'null'],
                    ]
                );
            }
        }

        return 0;
    }

    /**
     * Check all IPs usage without syncing
     */
    private function checkAllIps(): int
    {
        $this->info('Checking all IPs usage...');

        $usedIps = $this->vmSyncService->getAllUsedIps();

        $this->info("✅ Found " . count($usedIps) . " IPs being used by VMs");

        if (count($usedIps) > 0) {
            $this->table(
                ['IP', 'VM ID', 'Node', 'Name', 'Status'],
                array_map(function ($ip) {
                    return [
                        $ip['ip'],
                        $ip['vmid'] ?? 'null',
                        $ip['node'] ?? 'null',
                        $ip['name'] ?? 'null',
                        $ip['status'] ?? 'null',
                    ];
                }, $usedIps)
            );
        }

        return 0;
    }

    /**
     * Show comparison between database and VM data
     */
    private function showComparison(): int
    {
        $this->info('Comparing database IPs with VM data...');

        // Get all IPs from database
        $dbIps = \App\Models\QueueIp::with('range')->get();

        // Get all used IPs from VM data
        $vmIps = $this->vmSyncService->getAllUsedIps();

        // Create comparison
        $vmIpMap = [];
        foreach ($vmIps as $vmIp) {
            $vmIpMap[$vmIp['ip']] = $vmIp;
        }

        $ipsInBoth = $dbIps->filter(function ($ip) use ($vmIpMap) {
            return isset($vmIpMap[$ip->ip]);
        });

        $ipsOnlyInDb = $dbIps->filter(function ($ip) use ($vmIpMap) {
            return !isset($vmIpMap[$ip->ip]);
        });

        $ipsOnlyInVm = array_filter($vmIps, function ($vmIp) use ($dbIps) {
            return !$dbIps->contains('ip', $vmIp['ip']);
        });

        $this->info("📊 Comparison Results:");
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Database IPs', $dbIps->count()],
                ['Total VM IPs', count($vmIps)],
                ['IPs in Both', $ipsInBoth->count()],
                ['IPs Only in Database', $ipsOnlyInDb->count()],
                ['IPs Only in VM Data', count($ipsOnlyInVm)],
            ]
        );

        if ($ipsInBoth->count() > 0) {
            $this->info("\n🔗 IPs found in both database and VM data:");
            $this->table(
                ['IP', 'Range', 'DB VM ID', 'VM ID', 'DB Status', 'VM Status'],
                $ipsInBoth->map(function ($ip) use ($vmIpMap) {
                    $vmData = $vmIpMap[$ip->ip];
                    return [
                        $ip->ip,
                        $ip->range->queue_name ?? 'N/A',
                        $ip->vm_id ?? 'null',
                        $vmData['vmid'] ?? 'null',
                        $ip->status ?? 'null',
                        $vmData['status'] ?? 'null',
                    ];
                })->toArray()
            );
        }

        if (count($ipsOnlyInVm) > 0) {
            $this->warn("\n⚠️  IPs only in VM data (not in database):");
            $this->table(
                ['IP', 'VM ID', 'Node', 'Name', 'Status'],
                array_map(function ($ip) {
                    return [
                        $ip['ip'],
                        $ip['vmid'] ?? 'null',
                        $ip['node'] ?? 'null',
                        $ip['name'] ?? 'null',
                        $ip['status'] ?? 'null',
                    ];
                }, $ipsOnlyInVm)
            );
        }

        return 0;
    }
}
