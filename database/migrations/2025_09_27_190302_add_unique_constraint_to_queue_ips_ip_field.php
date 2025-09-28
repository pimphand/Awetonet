<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, remove any existing duplicate IPs
        $this->removeDuplicateIps();

        Schema::table('queue_ips', function (Blueprint $table) {
            // Add unique constraint to IP field
            $table->unique('ip', 'unique_queue_ips_ip');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('queue_ips', function (Blueprint $table) {
            $table->dropUnique('unique_queue_ips_ip');
        });
    }

    /**
     * Remove duplicate IPs before adding unique constraint
     */
    private function removeDuplicateIps(): void
    {
        // Find and remove duplicate IPs, keeping the first occurrence
        $duplicates = \DB::table('queue_ips')
            ->select('ip', \DB::raw('COUNT(*) as count'))
            ->groupBy('ip')
            ->having('count', '>', 1)
            ->get();

        foreach ($duplicates as $duplicate) {
            // Keep the first record (lowest ID) and delete the rest
            $firstRecord = \DB::table('queue_ips')
                ->where('ip', $duplicate->ip)
                ->orderBy('id')
                ->first();

            if ($firstRecord) {
                \DB::table('queue_ips')
                    ->where('ip', $duplicate->ip)
                    ->where('id', '>', $firstRecord->id)
                    ->delete();
            }
        }
    }
};
