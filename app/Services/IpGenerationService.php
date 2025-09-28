<?php

namespace App\Services;

use App\Models\QueueIp;
use App\Models\QueueIpRange;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class IpGenerationService
{
    /**
     * Generate IP addresses for a specific range
     *
     * @param int $rangeId
     * @param bool $clearExisting
     * @return array
     */
    public function generateIpsForRange(int $rangeId, bool $clearExisting = false): array
    {
        $range = QueueIpRange::findOrFail($rangeId);

        if (!$range->is_active) {
            throw new InvalidArgumentException('Cannot generate IPs for inactive range.');
        }

        $startIp = ip2long($range->start_ip);
        $endIp = ip2long($range->end_ip);

        if ($startIp === false || $endIp === false) {
            throw new InvalidArgumentException('Invalid IP address format.');
        }

        if ($startIp > $endIp) {
            throw new InvalidArgumentException('Start IP cannot be greater than end IP.');
        }

        // Clear existing IPs if requested
        if ($clearExisting) {
            QueueIp::where('queue_ip_range_id', $rangeId)->delete();
        }

        $generatedIps = [];
        $batchSize = 500;
        $ips = [];

        // Generate all IPs in the range
        for ($ipLong = $startIp; $ipLong <= $endIp; $ipLong++) {
            $ip = long2ip($ipLong);

            // Check for duplicates across all ranges
            $existingIp = QueueIp::where('ip', $ip)->first();

            if ($existingIp) {
                // If IP exists in this range and we're not clearing, skip
                if (!$clearExisting && $existingIp->queue_ip_range_id == $rangeId) {
                    continue;
                }

                // If IP exists in different range, log warning and skip
                if ($existingIp->queue_ip_range_id != $rangeId) {
                    Log::warning('IP already exists in different range', [
                        'ip' => $ip,
                        'existing_range_id' => $existingIp->queue_ip_range_id,
                        'attempted_range_id' => $rangeId
                    ]);
                    continue;
                }
            }

            $ips[] = [
                'queue_ip_range_id' => $rangeId,
                'ip' => $ip,
                'end_ip' => $range->subnet,
                'node' => null,
                'name' => null,
                'status' => 'available',
                'vm_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Insert in batches
            if (count($ips) >= $batchSize) {
                DB::table('queue_ips')->insert($ips);
                $generatedIps = array_merge($generatedIps, array_column($ips, 'ip'));
                $ips = [];
            }
        }

        // Insert remaining IPs
        if (!empty($ips)) {
            DB::table('queue_ips')->insert($ips);
            $generatedIps = array_merge($generatedIps, array_column($ips, 'ip'));
        }

        return [
            'range_id' => $rangeId,
            'range_name' => $range->queue_name,
            'start_ip' => $range->start_ip,
            'end_ip' => $range->end_ip,
            'total_generated' => count($generatedIps),
            'generated_ips' => $generatedIps,
        ];
    }

    /**
     * Generate IP addresses for all active ranges
     *
     * @param bool $clearExisting
     * @return array
     */
    public function generateIpsForAllRanges(bool $clearExisting = false): array
    {
        $ranges = QueueIpRange::where('is_active', true)->get();
        $results = [];

        foreach ($ranges as $range) {
            try {
                $result = $this->generateIpsForRange($range->id, $clearExisting);
                $results[] = $result;
            } catch (\Exception $e) {
                $results[] = [
                    'range_id' => $range->id,
                    'range_name' => $range->queue_name,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Get available IPs from a range
     *
     * @param int $rangeId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAvailableIps(int $rangeId)
    {
        return QueueIp::where('queue_ip_range_id', $rangeId)
            ->where('status', 'available')
            ->whereNull('vm_id')
            ->get();
    }

    /**
     * Get all IPs from a range
     *
     * @param int $rangeId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAllIps(int $rangeId)
    {
        return QueueIp::where('queue_ip_range_id', $rangeId)->get();
    }

    /**
     * Assign an IP to a VM
     *
     * @param string $ip
     * @param int $vmId
     * @param string $status
     * @return QueueIp
     */
    public function assignIpToVm(string $ip, int $vmId, string $status = 'assigned'): QueueIp
    {
        $queueIp = QueueIp::where('ip', $ip)->firstOrFail();

        $queueIp->update([
            'vm_id' => $vmId,
            'status' => $status,
        ]);

        return $queueIp;
    }

    /**
     * Release an IP from a VM
     *
     * @param string $ip
     * @return QueueIp
     */
    public function releaseIp(string $ip): QueueIp
    {
        $queueIp = QueueIp::where('ip', $ip)->firstOrFail();

        $queueIp->update([
            'vm_id' => null,
            'status' => 'available',
        ]);

        return $queueIp;
    }

    /**
     * Get IP statistics for a range
     *
     * @param int $rangeId
     * @return array
     */
    public function getIpStatistics(int $rangeId): array
    {
        $range = QueueIpRange::findOrFail($rangeId);
        $totalIps = QueueIp::where('queue_ip_range_id', $rangeId)->count();
        $availableIps = QueueIp::where('queue_ip_range_id', $rangeId)
            ->where('status', 'available')
            ->whereNull('vm_id')
            ->count();
        $assignedIps = QueueIp::where('queue_ip_range_id', $rangeId)
            ->whereNotNull('vm_id')
            ->count();

        return [
            'range_id' => $rangeId,
            'range_name' => $range->queue_name,
            'start_ip' => $range->start_ip,
            'end_ip' => $range->end_ip,
            'total_ips' => $totalIps,
            'available_ips' => $availableIps,
            'assigned_ips' => $assignedIps,
            'utilization_percentage' => $totalIps > 0 ? round(($assignedIps / $totalIps) * 100, 2) : 0,
        ];
    }

    /**
     * Check for duplicate IPs across all ranges
     *
     * @return array
     */
    public function checkForDuplicateIps(): array
    {
        $duplicates = DB::table('queue_ips')
            ->select('ip', DB::raw('COUNT(*) as count'), DB::raw('GROUP_CONCAT(id) as ids'), DB::raw('GROUP_CONCAT(queue_ip_range_id) as range_ids'))
            ->groupBy('ip')
            ->having('count', '>', 1)
            ->get();

        $duplicateData = [];
        foreach ($duplicates as $duplicate) {
            $ids = explode(',', $duplicate->ids);
            $rangeIds = explode(',', $duplicate->range_ids);

            $duplicateData[] = [
                'ip' => $duplicate->ip,
                'count' => $duplicate->count,
                'ids' => array_map('intval', $ids),
                'range_ids' => array_map('intval', $rangeIds),
            ];
        }

        return [
            'total_duplicates' => count($duplicates),
            'duplicates' => $duplicateData,
        ];
    }

    /**
     * Remove duplicate IPs, keeping the first occurrence
     *
     * @param bool $dryRun
     * @return array
     */
    public function removeDuplicateIps(bool $dryRun = false): array
    {
        $duplicates = $this->checkForDuplicateIps();
        $removedCount = 0;
        $removedDetails = [];

        foreach ($duplicates['duplicates'] as $duplicate) {
            // Keep the first record (lowest ID) and mark others for removal
            $firstId = min($duplicate['ids']);
            $idsToRemove = array_filter($duplicate['ids'], function ($id) use ($firstId) {
                return $id != $firstId;
            });

            foreach ($idsToRemove as $idToRemove) {
                if (!$dryRun) {
                    QueueIp::where('id', $idToRemove)->delete();
                }

                $removedDetails[] = [
                    'ip' => $duplicate['ip'],
                    'removed_id' => $idToRemove,
                    'kept_id' => $firstId,
                ];

                $removedCount++;
            }
        }

        Log::info('Duplicate IPs removal completed', [
            'total_removed' => $removedCount,
            'dry_run' => $dryRun
        ]);

        return [
            'total_removed' => $removedCount,
            'removed_details' => $removedDetails,
            'dry_run' => $dryRun,
        ];
    }

    /**
     * Validate IP range for overlaps with existing ranges
     *
     * @param string $startIp
     * @param string $endIp
     * @param int|null $excludeRangeId
     * @return array
     */
    public function validateIpRange(string $startIp, string $endIp, ?int $excludeRangeId = null): array
    {
        $startLong = ip2long($startIp);
        $endLong = ip2long($endIp);

        if ($startLong === false || $endLong === false) {
            return [
                'valid' => false,
                'error' => 'Invalid IP address format',
            ];
        }

        if ($startLong > $endLong) {
            return [
                'valid' => false,
                'error' => 'Start IP cannot be greater than end IP',
            ];
        }

        // Check for overlaps with existing ranges
        $query = QueueIpRange::where('is_active', true);
        if ($excludeRangeId) {
            $query->where('id', '!=', $excludeRangeId);
        }

        $existingRanges = $query->get();
        $overlaps = [];

        foreach ($existingRanges as $range) {
            $existingStart = ip2long($range->start_ip);
            $existingEnd = ip2long($range->end_ip);

            // Check for overlap
            if (($startLong <= $existingEnd) && ($endLong >= $existingStart)) {
                $overlaps[] = [
                    'range_id' => $range->id,
                    'range_name' => $range->queue_name,
                    'existing_start' => $range->start_ip,
                    'existing_end' => $range->end_ip,
                ];
            }
        }

        return [
            'valid' => empty($overlaps),
            'overlaps' => $overlaps,
            'error' => empty($overlaps) ? null : 'IP range overlaps with existing ranges',
        ];
    }
}
