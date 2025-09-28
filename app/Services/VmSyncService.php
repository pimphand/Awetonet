<?php

namespace App\Services;

use App\Models\QueueIp;
use App\Models\QueueIpRange;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class VmSyncService
{
    protected string $apiUrl;
    protected int $timeout;

    public function __construct()
    {
        $this->apiUrl = config('services.vm_api.url', 'https://dev.awetonet.io/api/list-ips');
        $this->timeout = config('services.vm_api.timeout', 30);
    }

    /**
     * Fetch VM data from external API
     *
     * @return array
     * @throws Exception
     */
    public function fetchVmData(): array
    {
        try {
            Log::info('Fetching VM data from API', ['url' => $this->apiUrl]);

            $response = Http::timeout($this->timeout)
                ->retry(3, 1000)
                ->get($this->apiUrl);

            if (!$response->successful()) {
                throw new Exception("API request failed with status: {$response->status()}");
            }

            $data = $response->json();

            if (!isset($data['success']) || !$data['success']) {
                throw new Exception('API returned unsuccessful response');
            }

            if (!isset($data['data']) || !is_array($data['data'])) {
                throw new Exception('Invalid data format from API');
            }

            Log::info('Successfully fetched VM data', [
                'count' => count($data['data']),
                'is_ip_available' => $data['is_ip_available'] ?? false
            ]);

            return $data['data'];
        } catch (Exception $e) {
            Log::error('Failed to fetch VM data from API', [
                'error' => $e->getMessage(),
                'url' => $this->apiUrl
            ]);
            throw $e;
        }
    }

    /**
     * Sync IP status with VM data from API
     *
     * @param bool $dryRun
     * @return array
     */
    public function syncIpWithVmData(bool $dryRun = false): array
    {
        try {
            $vmData = $this->fetchVmData();

            $results = [
                'total_vms' => count($vmData),
                'duplicate_vm_ips' => 0,
                'updated_ips' => 0,
                'flagged_active' => 0,
                'flagged_inactive' => 0,
                'new_ips' => 0,
                'errors' => [],
                'dry_run' => $dryRun,
                'details' => []
            ];

            // Create a map of IP -> VM data for quick lookup
            // Also check for duplicate IPs in VM data
            $vmIpMap = [];
            $duplicateVmIps = [];

            foreach ($vmData as $vm) {
                if (isset($vm['ip']) && filter_var($vm['ip'], FILTER_VALIDATE_IP)) {
                    $ip = $vm['ip'];

                    // Check for duplicates in VM data
                    if (isset($vmIpMap[$ip])) {
                        $duplicateVmIps[] = [
                            'ip' => $ip,
                            'existing_vm' => $vmIpMap[$ip],
                            'duplicate_vm' => [
                                'vmid' => $vm['vmid'] ?? null,
                                'node' => $vm['node'] ?? null,
                                'name' => $vm['name'] ?? null,
                                'status' => $vm['status'] ?? null,
                            ]
                        ];
                        Log::warning('Duplicate IP found in VM data', [
                            'ip' => $ip,
                            'existing_vm' => $vmIpMap[$ip],
                            'duplicate_vm' => $vm
                        ]);
                        continue; // Skip duplicate, keep first occurrence
                    }

                    $vmIpMap[$ip] = [
                        'vmid' => $vm['vmid'] ?? null,
                        'node' => $vm['node'] ?? null,
                        'name' => $vm['name'] ?? null,
                        'status' => $vm['status'] ?? null,
                    ];
                }
            }

            // Get all IPs from database
            $allIps = QueueIp::all();
            $updatedIps = [];
            $flaggedActive = [];
            $flaggedInactive = [];
            $newIps = [];

            foreach ($allIps as $queueIp) {
                $ip = $queueIp->ip;

                if (isset($vmIpMap[$ip])) {
                    $vmInfo = $vmIpMap[$ip];

                    // Check if update is needed
                    $needsUpdate = (
                        $queueIp->vm_id !== $vmInfo['vmid'] ||
                        $queueIp->node !== $vmInfo['node'] ||
                        $queueIp->name !== $vmInfo['name'] ||
                        $queueIp->status !== $vmInfo['status']
                    );

                    // Check if flagging is needed
                    $needsFlagging = !$queueIp->is_vm_active;

                    if ($needsUpdate || $needsFlagging) {
                        if (!$dryRun) {
                            // Update VM data
                            $queueIp->update([
                                'vm_id' => $vmInfo['vmid'],
                                'node' => $vmInfo['node'],
                                'name' => $vmInfo['name'],
                                'status' => $vmInfo['status'],
                            ]);

                            // Mark as VM active with flagging
                            $queueIp->markAsVmActive($vmInfo);
                        }

                        $updatedIps[] = [
                            'ip' => $ip,
                            'range_id' => $queueIp->queue_ip_range_id,
                            'old_data' => [
                                'vm_id' => $queueIp->vm_id,
                                'node' => $queueIp->node,
                                'name' => $queueIp->name,
                                'status' => $queueIp->status,
                                'is_vm_active' => $queueIp->is_vm_active,
                            ],
                            'new_data' => $vmInfo,
                            'action' => $needsFlagging ? 'flagged_active' : 'updated',
                        ];

                        $results['updated_ips']++;

                        if ($needsFlagging) {
                            $flaggedActive[] = [
                                'ip' => $ip,
                                'range_id' => $queueIp->queue_ip_range_id,
                                'vm_data' => $vmInfo,
                            ];
                            $results['flagged_active']++;
                        }
                    } else {
                        // IP already has correct data, just update sync timestamp
                        if (!$dryRun && !$queueIp->isRecentlySynced()) {
                            $queueIp->update(['last_vm_sync' => now()]);
                        }
                    }

                    // Remove from map to track which VMs don't have IPs in our database
                    unset($vmIpMap[$ip]);
                } else {
                    // IP is in database but not in VM data - mark as inactive
                    if ($queueIp->is_vm_active) {
                        if (!$dryRun) {
                            $queueIp->markAsVmInactive();
                        }

                        $flaggedInactive[] = [
                            'ip' => $ip,
                            'range_id' => $queueIp->queue_ip_range_id,
                            'old_vm_data' => [
                                'vm_id' => $queueIp->vm_id,
                                'node' => $queueIp->node,
                                'name' => $queueIp->name,
                                'status' => $queueIp->status,
                            ]
                        ];
                        $results['flagged_inactive']++;
                    }
                }
            }

            // Check for VMs that have IPs not in our database
            foreach ($vmIpMap as $ip => $vmInfo) {
                $newIps[] = [
                    'ip' => $ip,
                    'vm_data' => $vmInfo,
                ];
                $results['new_ips']++;
            }

            $results['duplicate_vm_ips'] = count($duplicateVmIps);
            $results['details']['updated_ips'] = $updatedIps;
            $results['details']['flagged_active'] = $flaggedActive;
            $results['details']['flagged_inactive'] = $flaggedInactive;
            $results['details']['new_ips'] = $newIps;
            $results['details']['duplicate_vm_ips'] = $duplicateVmIps;

            Log::info('IP sync completed with flagging and duplicate detection', [
                'updated_ips' => $results['updated_ips'],
                'flagged_active' => $results['flagged_active'],
                'flagged_inactive' => $results['flagged_inactive'],
                'new_ips' => $results['new_ips'],
                'duplicate_vm_ips' => $results['duplicate_vm_ips'],
                'dry_run' => $dryRun
            ]);

            return $results;
        } catch (Exception $e) {
            Log::error('IP sync failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Check if specific IP is being used by any VM
     *
     * @param string $ip
     * @return array|null
     */
    public function checkIpUsage(string $ip): ?array
    {
        try {
            $vmData = $this->fetchVmData();

            foreach ($vmData as $vm) {
                if (isset($vm['ip']) && $vm['ip'] === $ip) {
                    return [
                        'ip' => $ip,
                        'is_used' => true,
                        'vm_data' => [
                            'vmid' => $vm['vmid'] ?? null,
                            'node' => $vm['node'] ?? null,
                            'name' => $vm['name'] ?? null,
                            'status' => $vm['status'] ?? null,
                        ]
                    ];
                }
            }

            return [
                'ip' => $ip,
                'is_used' => false,
                'vm_data' => null
            ];
        } catch (Exception $e) {
            Log::error('Failed to check IP usage', [
                'ip' => $ip,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get all used IPs from VM data
     *
     * @return array
     */
    public function getAllUsedIps(): array
    {
        try {
            $vmData = $this->fetchVmData();

            $usedIps = [];
            foreach ($vmData as $vm) {
                if (isset($vm['ip']) && filter_var($vm['ip'], FILTER_VALIDATE_IP)) {
                    $usedIps[] = [
                        'ip' => $vm['ip'],
                        'vmid' => $vm['vmid'] ?? null,
                        'node' => $vm['node'] ?? null,
                        'name' => $vm['name'] ?? null,
                        'status' => $vm['status'] ?? null,
                    ];
                }
            }

            return $usedIps;
        } catch (Exception $e) {
            Log::error('Failed to get all used IPs', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Update specific IP with VM data
     *
     * @param string $ip
     * @param bool $dryRun
     * @return array
     */
    public function updateSpecificIp(string $ip, bool $dryRun = false): array
    {
        try {
            $vmInfo = $this->checkIpUsage($ip);

            if (!$vmInfo['is_used']) {
                return [
                    'ip' => $ip,
                    'updated' => false,
                    'message' => 'IP is not being used by any VM',
                    'vm_data' => null
                ];
            }

            $queueIp = QueueIp::where('ip', $ip)->first();

            if (!$queueIp) {
                return [
                    'ip' => $ip,
                    'updated' => false,
                    'message' => 'IP not found in database',
                    'vm_data' => $vmInfo['vm_data']
                ];
            }

            $vmData = $vmInfo['vm_data'];

            if (!$dryRun) {
                $queueIp->update([
                    'vm_id' => $vmData['vmid'],
                    'node' => $vmData['node'],
                    'name' => $vmData['name'],
                    'status' => $vmData['status'],
                ]);
            }

            return [
                'ip' => $ip,
                'updated' => true,
                'message' => $dryRun ? 'Would update IP with VM data' : 'IP updated successfully',
                'vm_data' => $vmData,
                'range_id' => $queueIp->queue_ip_range_id
            ];
        } catch (Exception $e) {
            Log::error('Failed to update specific IP', [
                'ip' => $ip,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get VM flagging statistics
     *
     * @return array
     */
    public function getVmFlaggingStatistics(): array
    {
        $totalIps = QueueIp::count();
        $activeVmIps = QueueIp::where('is_vm_active', true)->count();
        $inactiveVmIps = QueueIp::where('is_vm_active', false)->count();
        $neverSynced = QueueIp::whereNull('last_vm_sync')->count();
        $recentlySynced = QueueIp::where('last_vm_sync', '>=', now()->subMinutes(5))->count();

        $ranges = QueueIpRange::withCount([
            'ips',
            'ips as active_vm_ips_count' => function ($query) {
                $query->where('is_vm_active', true);
            },
            'ips as inactive_vm_ips_count' => function ($query) {
                $query->where('is_vm_active', false);
            }
        ])->get();

        return [
            'overview' => [
                'total_ips' => $totalIps,
                'active_vm_ips' => $activeVmIps,
                'inactive_vm_ips' => $inactiveVmIps,
                'never_synced' => $neverSynced,
                'recently_synced' => $recentlySynced,
                'utilization_percentage' => $totalIps > 0 ? round(($activeVmIps / $totalIps) * 100, 2) : 0,
            ],
            'by_range' => $ranges->map(function ($range) {
                return [
                    'range_id' => $range->id,
                    'range_name' => $range->queue_name,
                    'total_ips' => $range->ips_count,
                    'active_vm_ips' => $range->active_vm_ips_count,
                    'inactive_vm_ips' => $range->inactive_vm_ips_count,
                    'utilization_percentage' => $range->ips_count > 0 ?
                        round(($range->active_vm_ips_count / $range->ips_count) * 100, 2) : 0,
                ];
            }),
            'status_distribution' => QueueIp::selectRaw('vm_status_last_seen, COUNT(*) as count')
                ->whereNotNull('vm_status_last_seen')
                ->groupBy('vm_status_last_seen')
                ->get()
                ->pluck('count', 'vm_status_last_seen'),
        ];
    }

    /**
     * Get IPs with detailed flagging information
     *
     * @param int|null $rangeId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getIpsWithFlaggingInfo(?int $rangeId = null)
    {
        $query = QueueIp::with('range');

        if ($rangeId) {
            $query->where('queue_ip_range_id', $rangeId);
        }

        return $query->get()->map(function ($ip) {
            return [
                'id' => $ip->id,
                'ip' => $ip->ip,
                'range_id' => $ip->queue_ip_range_id,
                'range_name' => $ip->range->queue_name ?? null,
                'vm_id' => $ip->vm_id,
                'node' => $ip->node,
                'name' => $ip->name,
                'status' => $ip->status,
                'is_vm_active' => $ip->is_vm_active,
                'last_vm_sync' => $ip->last_vm_sync?->toISOString(),
                'vm_detected_at' => $ip->vm_detected_at?->toISOString(),
                'vm_status_last_seen' => $ip->vm_status_last_seen,
                'sync_history_summary' => $ip->getSyncHistorySummary(),
                'is_recently_synced' => $ip->isRecentlySynced(),
            ];
        });
    }
}
