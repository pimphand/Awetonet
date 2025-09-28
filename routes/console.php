<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Models\QueueIpRange;
use App\Models\QueueIp;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('queue:sync-ips {--url=https://dev.awetonet.io/api/list-ips}', function () {
    $url = (string) $this->option('url');

    $this->info("Fetching IP list from {$url}...");

    $response = Http::timeout(20)->get($url);
    if (!$response->ok()) {
        $this->error('Failed to fetch IP list: HTTP ' . $response->status());
        return 1;
    }

    $json = $response->json();
    if (!is_array($json) || !($json['success'] ?? false) || !is_array($json['data'] ?? null)) {
        $this->error('Unexpected response format.');
        return 1;
    }

    $data = $json['data'];
    $now = Carbon::now();

    // GROUPING: cluster IPs per /24 into blocks of 10 (e.g., 35-44) starting from the minimum octet present
    $prefixToMinOctet = [];
    $ipsParsed = [];
    foreach ($data as $item) {
        $ip = (string)($item['ip'] ?? '');
        if ($ip === '') {
            continue;
        }
        $parts = explode('.', $ip);
        if (count($parts) !== 4) {
            continue;
        }
        $octet = (int) $parts[3];
        $prefix = $parts[0] . '.' . $parts[1] . '.' . $parts[2];
        if (!isset($prefixToMinOctet[$prefix]) || $octet < $prefixToMinOctet[$prefix]) {
            $prefixToMinOctet[$prefix] = $octet;
        }
        $ipsParsed[] = [
            'ip' => $ip,
            'prefix' => $prefix,
            'octet' => $octet,
            'node' => $item['node'] ?? null,
            'name' => $item['name'] ?? null,
            'status' => $item['status'] ?? null,
            'vmid' => $item['vmid'] ?? null,
        ];
    }

    // Determine required groups and ensure ranges exist
    $groupKeyToStartEnd = [];
    foreach ($ipsParsed as $row) {
        $minBase = $prefixToMinOctet[$row['prefix']] ?? 0;
        $groupStartOctet = $minBase + (int) floor(($row['octet'] - $minBase) / 10) * 10;
        $groupEndOctet = min($groupStartOctet + 9, 255);
        $startIp = $row['prefix'] . '.' . $groupStartOctet;
        $endIp = $row['prefix'] . '.' . $groupEndOctet;
        $groupKey = $startIp . '|' . $endIp;
        $groupKeyToStartEnd[$groupKey] = [$startIp, $endIp];
    }

    // Load existing active ranges and map by start|end
    $existingRanges = QueueIpRange::query()
        ->where('is_active', true)
        ->get(['id', 'start_ip', 'end_ip'])
        ->reduce(function ($carry, $r) {
            $carry[$r->start_ip . '|' . $r->end_ip] = (int) $r->id;
            return $carry;
        }, []);

    $groupToRangeId = [];
    foreach ($groupKeyToStartEnd as $key => [$startIp, $endIp]) {
        if (isset($existingRanges[$key])) {
            $groupToRangeId[$key] = $existingRanges[$key];
            continue;
        }
        $range = QueueIpRange::create([
            'queue_name' => 'auto group ' . $startIp . ' to ' . $endIp,
            'start_ip' => $startIp,
            'end_ip' => $endIp,
            'subnet' => '/24',
            'description' => 'Auto-created (per-10) by queue:sync-ips',
            'is_active' => true,
        ]);
        $groupToRangeId[$key] = (int) $range->id;
    }

    // Prepare rows to upsert with grouped range ids
    $rows = [];
    foreach ($ipsParsed as $row) {
        $minBase = $prefixToMinOctet[$row['prefix']] ?? 0;
        $groupStartOctet = $minBase + (int) floor(($row['octet'] - $minBase) / 10) * 10;
        $groupEndOctet = min($groupStartOctet + 9, 255);
        $startIp = $row['prefix'] . '.' . $groupStartOctet;
        $endIp = $row['prefix'] . '.' . $groupEndOctet;
        $groupKey = $startIp . '|' . $endIp;
        $rangeId = $groupToRangeId[$groupKey] ?? null;
        if ($rangeId === null) {
            continue;
        }

        $rows[$row['ip']] = [
            'queue_ip_range_id' => $rangeId,
            'ip' => $row['ip'],
            'end_ip' => null,
            'node' => $row['node'],
            'name' => $row['name'],
            'status' => $row['status'],
            'vm_id' => $row['vmid'],
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    if (empty($rows)) {
        $this->warn('No IP rows to upsert.');
        return 0;
    }

    // Upsert based on IP uniqueness
    DB::table('queue_ips')->upsert(array_values($rows), ['ip'], [
        'queue_ip_range_id',
        'end_ip',
        'node',
        'name',
        'status',
        'vm_id',
        'updated_at',
    ]);

    $this->info('Upserted ' . count($rows) . ' IP rows.');
    return 0;
})->purpose('Fetch IP list and sync into queue_ips; ensures queue_ip_ranges exist');

Artisan::command('queue:check-ranges {--url=https://dev.awetonet.io/api/list-ips}', function () {
    $url = (string) $this->option('url');

    $this->info("Checking IP ranges from database and comparing with API data from {$url}...");

    // Get all active IP ranges from database
    $existingRanges = QueueIpRange::where('is_active', true)
        ->with('ips')
        ->get();

    $this->info("Found " . $existingRanges->count() . " active IP ranges in database:");

    foreach ($existingRanges as $range) {
        $this->line("  - Range ID {$range->id}: {$range->start_ip} to {$range->end_ip} ({$range->queue_name})");
        $this->line("    IPs in range: " . $range->ips->count());

        // Show some sample IPs from this range
        $sampleIps = $range->ips->take(3)->pluck('ip')->toArray();
        if (!empty($sampleIps)) {
            $this->line("    Sample IPs: " . implode(', ', $sampleIps) . ($range->ips->count() > 3 ? '...' : ''));
        }
    }

    // Fetch API data for comparison
    $this->info("\nFetching API data for comparison...");
    $response = Http::timeout(20)->get($url);
    if (!$response->ok()) {
        $this->error('Failed to fetch IP list: HTTP ' . $response->status());
        return 1;
    }

    $json = $response->json();
    if (!is_array($json) || !($json['success'] ?? false) || !is_array($json['data'] ?? null)) {
        $this->error('Unexpected response format.');
        return 1;
    }

    $apiData = $json['data'];
    $this->info("API returned " . count($apiData) . " IPs");

    // Group API IPs by their /24 subnet
    $apiIpsBySubnet = [];
    foreach ($apiData as $item) {
        $ip = (string)($item['ip'] ?? '');
        if ($ip === '') continue;

        $parts = explode('.', $ip);
        if (count($parts) !== 4) continue;

        $subnet = $parts[0] . '.' . $parts[1] . '.' . $parts[2];
        if (!isset($apiIpsBySubnet[$subnet])) {
            $apiIpsBySubnet[$subnet] = [];
        }
        $apiIpsBySubnet[$subnet][] = [
            'ip' => $ip,
            'node' => $item['node'] ?? null,
            'name' => $item['name'] ?? null,
            'status' => $item['status'] ?? null,
            'vmid' => $item['vmid'] ?? null,
        ];
    }

    $this->info("\nAPI IPs grouped by subnet:");
    foreach ($apiIpsBySubnet as $subnet => $ips) {
        $this->line("  - {$subnet}.x: " . count($ips) . " IPs");
    }

    // Check which API IPs fall within existing ranges
    $this->info("\nChecking which API IPs fall within existing ranges:");
    $matched = 0;
    $unmatched = [];

    foreach ($apiData as $item) {
        $ip = (string)($item['ip'] ?? '');
        if ($ip === '') continue;

        $foundInRange = false;
        foreach ($existingRanges as $range) {
            if (ipInRange($ip, $range->start_ip, $range->end_ip)) {
                $this->line("  ✓ {$ip} found in range {$range->start_ip}-{$range->end_ip} (ID: {$range->id})");
                $foundInRange = true;
                $matched++;
                break;
            }
        }

        if (!$foundInRange) {
            $unmatched[] = $item;
        }
    }

    $this->info("\nSummary:");
    $this->info("  - Total API IPs: " . count($apiData));
    $this->info("  - Matched in existing ranges: {$matched}");
    $this->info("  - Not in any range: " . count($unmatched));

    if (!empty($unmatched)) {
        $this->warn("\nUnmatched IPs (not in any existing range):");
        foreach ($unmatched as $item) {
            $this->line("  - {$item['ip']} ({$item['name']} - {$item['status']})");
        }
    }

    return 0;
})->purpose('Check existing IP ranges against API data and show comparison');

/**
 * Check if an IP address falls within a range
 */
function ipInRange($ip, $startIp, $endIp)
{
    $ipLong = ip2long($ip);
    $startLong = ip2long($startIp);
    $endLong = ip2long($endIp);

    if ($ipLong === false || $startLong === false || $endLong === false) {
        return false;
    }

    return $ipLong >= $startLong && $ipLong <= $endLong;
}

Artisan::command('queue:create-ip-ranges {--url=https://dev.awetonet.io/api/list-ips}', function () {
    $url = (string) $this->option('url');

    $this->info("Creating IP ranges from existing ranges and populating queue_ips table...");

    // Get all active IP ranges from database
    $existingRanges = QueueIpRange::where('is_active', true)->get();

    if ($existingRanges->isEmpty()) {
        $this->warn('No active IP ranges found in database.');
        return 1;
    }

    $this->info("Found " . $existingRanges->count() . " active IP ranges");

    // Fetch API data
    $this->info("Fetching API data from {$url}...");
    $response = Http::timeout(20)->get($url);
    if (!$response->ok()) {
        $this->error('Failed to fetch IP list: HTTP ' . $response->status());
        return 1;
    }

    $json = $response->json();
    if (!is_array($json) || !($json['success'] ?? false) || !is_array($json['data'] ?? null)) {
        $this->error('Unexpected response format.');
        return 1;
    }

    $apiData = $json['data'];
    $this->info("API returned " . count($apiData) . " IPs");

    $now = Carbon::now();
    $createdCount = 0;
    $updatedCount = 0;

    // Process each range
    foreach ($existingRanges as $range) {
        $this->info("\nProcessing range: {$range->start_ip} to {$range->end_ip} (ID: {$range->id})");

        // Find API IPs that fall within this range
        $ipsInRange = [];
        foreach ($apiData as $item) {
            $ip = (string)($item['ip'] ?? '');
            if ($ip === '' || !ipInRange($ip, $range->start_ip, $range->end_ip)) {
                continue;
            }

            $ipsInRange[] = [
                'queue_ip_range_id' => $range->id,
                'ip' => $ip,
                'end_ip' => null,
                'node' => $item['node'] ?? null,
                'name' => $item['name'] ?? null,
                'status' => $item['status'] ?? null,
                'vm_id' => $item['vmid'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (empty($ipsInRange)) {
            $this->warn("  No API IPs found in this range");
            continue;
        }

        $this->info("  Found " . count($ipsInRange) . " IPs in this range");

        // Upsert the IPs for this range
        try {
            DB::table('queue_ips')->upsert($ipsInRange, ['ip'], [
                'queue_ip_range_id',
                'end_ip',
                'node',
                'name',
                'status',
                'vm_id',
                'updated_at',
            ]);

            $this->info("  ✓ Upserted " . count($ipsInRange) . " IPs for range {$range->id}");
            $createdCount += count($ipsInRange);
        } catch (\Exception $e) {
            $this->error("  ✗ Failed to upsert IPs for range {$range->id}: " . $e->getMessage());
        }
    }

    $this->info("\nSummary:");
    $this->info("  - Processed " . $existingRanges->count() . " IP ranges");
    $this->info("  - Total IPs processed: " . $createdCount);

    return 0;
})->purpose('Create IP entries in queue_ips table based on existing IP ranges and API data');

Artisan::command('queue:summary {--url=https://dev.awetonet.io/api/list-ips}', function () {
    $url = (string) $this->option('url');

    $this->info("=== Queue IP Management Summary ===");

    // Database summary
    $totalRanges = QueueIpRange::count();
    $activeRanges = QueueIpRange::where('is_active', true)->count();
    $totalIps = QueueIp::count();
    $rangesWithIps = QueueIpRange::where('is_active', true)
        ->whereHas('ips')
        ->count();

    $this->info("\n📊 Database Status:");
    $this->info("  - Total IP ranges: {$totalRanges}");
    $this->info("  - Active IP ranges: {$activeRanges}");
    $this->info("  - Total IPs in queue_ips: {$totalIps}");
    $this->info("  - Ranges with IPs: {$rangesWithIps}");

    // Show active ranges with IP counts
    if ($activeRanges > 0) {
        $this->info("\n📋 Active IP Ranges:");
        $ranges = QueueIpRange::where('is_active', true)
            ->withCount('ips')
            ->orderBy('id')
            ->get();

        foreach ($ranges as $range) {
            $this->line("  - ID {$range->id}: {$range->start_ip} to {$range->end_ip} ({$range->ips_count} IPs) - {$range->queue_name}");
        }
    }

    // API comparison
    $this->info("\n🌐 API Data Comparison:");
    try {
        $response = Http::timeout(10)->get($url);
        if ($response->ok()) {
            $json = $response->json();
            if (is_array($json) && ($json['success'] ?? false) && is_array($json['data'] ?? null)) {
                $apiIps = count($json['data']);
                $this->info("  - API returned: {$apiIps} IPs");
                $this->info("  - Database has: {$totalIps} IPs");

                if ($apiIps > 0) {
                    $coverage = round(($totalIps / $apiIps) * 100, 1);
                    $this->info("  - Coverage: {$coverage}%");
                }
            } else {
                $this->warn("  - API returned unexpected format");
            }
        } else {
            $this->warn("  - Failed to fetch API data (HTTP {$response->status()})");
        }
    } catch (\Exception $e) {
        $this->warn("  - API request failed: " . $e->getMessage());
    }

    $this->info("\n💡 Available Commands:");
    $this->line("  - php artisan queue:sync-ips     # Sync API data with auto-grouping");
    $this->line("  - php artisan queue:check-ranges # Check ranges against API data");
    $this->line("  - php artisan queue:create-ip-ranges # Create IPs from existing ranges");
    $this->line("  - php artisan queue:summary     # Show this summary");

    return 0;
})->purpose('Show comprehensive summary of queue IP management status');
