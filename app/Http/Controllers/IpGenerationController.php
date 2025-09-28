<?php

namespace App\Http\Controllers;

use App\Services\IpGenerationService;
use App\Services\VmSyncService;
use App\Models\QueueIpRange;
use App\Models\QueueIp;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class IpGenerationController extends Controller
{
    protected IpGenerationService $ipGenerationService;
    protected VmSyncService $vmSyncService;

    public function __construct(IpGenerationService $ipGenerationService, VmSyncService $vmSyncService)
    {
        $this->ipGenerationService = $ipGenerationService;
        $this->vmSyncService = $vmSyncService;
    }

    /**
     * Generate IP addresses for a specific range
     *
     * @param Request $request
     * @param int $rangeId
     * @return JsonResponse
     */
    public function generateForRange(Request $request, int $rangeId): JsonResponse
    {
        try {
            $request->validate([
                'clear_existing' => 'boolean',
            ]);

            $clearExisting = $request->boolean('clear_existing', false);
            $result = $this->ipGenerationService->generateIpsForRange($rangeId, $clearExisting);

            return response()->json([
                'success' => true,
                'message' => 'IP addresses generated successfully',
                'data' => $result,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate IP addresses',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate IP addresses for all active ranges
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function generateForAllRanges(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'clear_existing' => 'boolean',
            ]);

            $clearExisting = $request->boolean('clear_existing', false);
            $results = $this->ipGenerationService->generateIpsForAllRanges($clearExisting);

            $successCount = count(array_filter($results, function ($result) {
                return !isset($result['error']);
            }));

            return response()->json([
                'success' => true,
                'message' => "IP addresses generated for {$successCount} ranges",
                'data' => $results,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate IP addresses',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get available IPs from a range
     *
     * @param int $rangeId
     * @return JsonResponse
     */
    public function getAvailableIps(int $rangeId): JsonResponse
    {
        try {
            $ips = $this->ipGenerationService->getAvailableIps($rangeId);

            return response()->json([
                'success' => true,
                'data' => $ips,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve available IPs',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all IPs from a range
     *
     * @param int $rangeId
     * @return JsonResponse
     */
    public function getAllIps(int $rangeId): JsonResponse
    {
        try {
            $ips = $this->ipGenerationService->getAllIps($rangeId);

            return response()->json([
                'success' => true,
                'data' => $ips,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve IPs',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get IP statistics for a range
     *
     * @param int $rangeId
     * @return JsonResponse
     */
    public function getStatistics(int $rangeId): JsonResponse
    {
        try {
            $statistics = $this->ipGenerationService->getIpStatistics($rangeId);

            return response()->json([
                'success' => true,
                'data' => $statistics,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve IP statistics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Assign an IP to a VM
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function assignIp(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'ip' => 'required|string|ip',
                'vm_id' => 'required|integer',
                'status' => 'string|in:assigned,in_use,reserved',
            ]);

            $queueIp = $this->ipGenerationService->assignIpToVm(
                $request->ip,
                $request->vm_id,
                $request->input('status', 'assigned')
            );

            return response()->json([
                'success' => true,
                'message' => 'IP assigned successfully',
                'data' => $queueIp,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign IP',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Release an IP from a VM
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function releaseIp(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'ip' => 'required|string|ip',
            ]);

            $queueIp = $this->ipGenerationService->releaseIp($request->ip);

            return response()->json([
                'success' => true,
                'message' => 'IP released successfully',
                'data' => $queueIp,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to release IP',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all IP ranges
     *
     * @return JsonResponse
     */
    public function getRanges(): JsonResponse
    {
        try {
            $ranges = QueueIpRange::with(['ips' => function ($query) {
                $query->select('queue_ip_range_id', 'status', 'vm_id');
            }])->get();

            // Add statistics to each range
            $ranges->each(function ($range) {
                $range->statistics = $this->ipGenerationService->getIpStatistics($range->id);
            });

            return response()->json([
                'success' => true,
                'data' => $ranges,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve IP ranges',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sync all IPs with VM data from external API
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function syncWithVmData(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'dry_run' => 'boolean',
            ]);

            $dryRun = $request->boolean('dry_run', false);
            $result = $this->vmSyncService->syncIpWithVmData($dryRun);

            return response()->json([
                'success' => true,
                'message' => $dryRun ? 'Dry run completed' : 'IP sync completed successfully',
                'data' => $result,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to sync IP with VM data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check if specific IP is being used by any VM
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function checkIpUsage(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'ip' => 'required|string|ip',
            ]);

            $result = $this->vmSyncService->checkIpUsage($request->ip);

            return response()->json([
                'success' => true,
                'data' => $result,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to check IP usage',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update specific IP with VM data
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updateIpWithVmData(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'ip' => 'required|string|ip',
                'dry_run' => 'boolean',
            ]);

            $dryRun = $request->boolean('dry_run', false);
            $result = $this->vmSyncService->updateSpecificIp($request->ip, $dryRun);

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'data' => $result,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update IP with VM data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all used IPs from VM data
     *
     * @return JsonResponse
     */
    public function getAllUsedIps(): JsonResponse
    {
        try {
            $usedIps = $this->vmSyncService->getAllUsedIps();

            return response()->json([
                'success' => true,
                'data' => $usedIps,
                'count' => count($usedIps),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get used IPs',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get IP comparison between database and VM data
     *
     * @return JsonResponse
     */
    public function getIpComparison(): JsonResponse
    {
        try {
            // Get all IPs from database
            $dbIps = QueueIp::with('range')->get();

            // Get all used IPs from VM data
            $vmIps = $this->vmSyncService->getAllUsedIps();

            // Create comparison data
            $vmIpMap = [];
            foreach ($vmIps as $vmIp) {
                $vmIpMap[$vmIp['ip']] = $vmIp;
            }

            $comparison = [
                'database_ips' => $dbIps->map(function ($ip) use ($vmIpMap) {
                    return [
                        'ip' => $ip->ip,
                        'range_id' => $ip->queue_ip_range_id,
                        'range_name' => $ip->range->queue_name ?? null,
                        'vm_id' => $ip->vm_id,
                        'node' => $ip->node,
                        'name' => $ip->name,
                        'status' => $ip->status,
                        'is_used_by_vm' => isset($vmIpMap[$ip->ip]),
                        'vm_data' => $vmIpMap[$ip->ip] ?? null,
                    ];
                }),
                'vm_only_ips' => array_filter($vmIps, function ($vmIp) use ($dbIps) {
                    return !$dbIps->contains('ip', $vmIp['ip']);
                }),
                'statistics' => [
                    'total_database_ips' => $dbIps->count(),
                    'total_vm_ips' => count($vmIps),
                    'ips_in_both' => $dbIps->filter(function ($ip) use ($vmIpMap) {
                        return isset($vmIpMap[$ip->ip]);
                    })->count(),
                    'ips_only_in_database' => $dbIps->filter(function ($ip) use ($vmIpMap) {
                        return !isset($vmIpMap[$ip->ip]);
                    })->count(),
                    'ips_only_in_vm' => count(array_filter($vmIps, function ($vmIp) use ($dbIps) {
                        return !$dbIps->contains('ip', $vmIp['ip']);
                    })),
                ]
            ];

            return response()->json([
                'success' => true,
                'data' => $comparison,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get IP comparison',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get VM flagging statistics
     *
     * @return JsonResponse
     */
    public function getVmFlaggingStatistics(): JsonResponse
    {
        try {
            $statistics = $this->vmSyncService->getVmFlaggingStatistics();

            return response()->json([
                'success' => true,
                'data' => $statistics,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve VM flagging statistics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get IPs with flagging information
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getIpsWithFlagging(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'range_id' => 'nullable|integer|exists:queue_ip_ranges,id',
            ]);

            $rangeId = $request->input('range_id');
            $ips = $this->vmSyncService->getIpsWithFlaggingInfo($rangeId);

            return response()->json([
                'success' => true,
                'data' => $ips,
                'count' => $ips->count(),
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve IPs with flagging information',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check for duplicate IPs
     *
     * @return JsonResponse
     */
    public function checkDuplicateIps(): JsonResponse
    {
        try {
            $duplicates = $this->ipGenerationService->checkForDuplicateIps();

            return response()->json([
                'success' => true,
                'data' => $duplicates,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to check for duplicate IPs',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove duplicate IPs
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function removeDuplicateIps(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'dry_run' => 'boolean',
            ]);

            $dryRun = $request->boolean('dry_run', true); // Default to dry run for safety
            $result = $this->ipGenerationService->removeDuplicateIps($dryRun);

            return response()->json([
                'success' => true,
                'message' => $dryRun ? 'Dry run completed - no duplicates were removed' : 'Duplicate IPs removed successfully',
                'data' => $result,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove duplicate IPs',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validate IP range for overlaps
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function validateIpRange(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'start_ip' => 'required|string|ip',
                'end_ip' => 'required|string|ip',
                'exclude_range_id' => 'nullable|integer|exists:queue_ip_ranges,id',
            ]);

            $result = $this->ipGenerationService->validateIpRange(
                $request->start_ip,
                $request->end_ip,
                $request->input('exclude_range_id')
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to validate IP range',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
