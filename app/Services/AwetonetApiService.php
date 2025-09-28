<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AwetonetApiService
{
    protected string $baseUrl;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = config('services.awetonet.base_url', 'https://dev.awetonet.io');
        $this->timeout = config('services.awetonet.timeout', 30);
    }

    /**
     * Fetch VM data from Awetonet API
     *
     * @return array|null
     */
    public function fetchVmData(): ?array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->get($this->baseUrl . '/api/list-ips');

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['success']) && $data['success'] && isset($data['data'])) {
                    Log::info('Successfully fetched VM data from Awetonet API', [
                        'count' => count($data['data']),
                        'is_ip_available' => $data['is_ip_available'] ?? false
                    ]);

                    return $data['data'];
                } else {
                    Log::warning('API returned unsuccessful response', ['response' => $data]);
                    return null;
                }
            } else {
                Log::error('Failed to fetch VM data from Awetonet API', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Exception while fetching VM data from Awetonet API', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Get VM data for a specific IP
     *
     * @param string $ip
     * @return array|null
     */
    public function getVmDataByIp(string $ip): ?array
    {
        $vmData = $this->fetchVmData();

        if (!$vmData) {
            return null;
        }

        foreach ($vmData as $vm) {
            if ($vm['ip'] === $ip) {
                return $vm;
            }
        }

        return null;
    }

    /**
     * Check if API is available
     *
     * @return bool
     */
    public function isApiAvailable(): bool
    {
        try {
            $response = Http::timeout(10)->get($this->baseUrl . '/api/list-ips');
            return $response->successful();
        } catch (\Exception $e) {
            Log::warning('API availability check failed', ['message' => $e->getMessage()]);
            return false;
        }
    }
}
