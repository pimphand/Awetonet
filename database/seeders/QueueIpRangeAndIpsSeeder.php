<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QueueIpRangeAndIpsSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $ranges = [
            [
                'id' => 37,
                'queue_name' => 'dev queue range 1',
                'start_ip' => '10.130.0.21',
                'end_ip' => '10.130.0.24',
                'subnet' => '/24',
                'description' => null,
                'is_active' => true,
                'created_at' => '2025-09-26 08:52:33',
                'updated_at' => '2025-09-26 08:52:33',
            ],
            [
                'id' => 38,
                'queue_name' => 'dev queue range 2',
                'start_ip' => '10.130.0.35',
                'end_ip' => '10.130.0.44',
                'subnet' => '/24',
                'description' => null,
                'is_active' => true,
                'created_at' => '2025-09-26 08:52:33',
                'updated_at' => '2025-09-26 08:52:33',
            ],
            [
                'id' => 39,
                'queue_name' => 'dev queue range 3',
                'start_ip' => '10.130.0.45',
                'end_ip' => '10.130.0.54',
                'subnet' => '/24',
                'description' => null,
                'is_active' => true,
                'created_at' => '2025-09-26 08:52:33',
                'updated_at' => '2025-09-26 08:52:33',
            ],
        ];

        // Insert ranges (id provided explicitly)
        DB::table('queue_ip_ranges')->upsert($ranges, ['id']);

        // Expand to child queue_ips rows
        foreach ($ranges as $range) {
            $start = ip2long($range['start_ip']);
            $end = ip2long($range['end_ip']);
            if ($start === false || $end === false) {
                continue;
            }

            $rows = [];
            for ($ipLong = $start; $ipLong <= $end; $ipLong++) {
                $rows[] = [
                    'queue_ip_range_id' => $range['id'],
                    'ip' => long2ip($ipLong),
                    'end_ip' => "/24",
                    'vm_id' => null,
                    'created_at' => $range['created_at'],
                    'updated_at' => $range['updated_at'],
                ];
            }

            if (!empty($rows)) {
                // Insert in chunks to be safe
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('queue_ips')->insert($chunk);
                }
            }
        }
    }
}
