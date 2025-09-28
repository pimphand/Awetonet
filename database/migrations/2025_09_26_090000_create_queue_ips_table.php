<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            CREATE TABLE `queue_ip_ranges` (
            `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            `queue_name` varchar(255) NOT NULL,
            `start_ip` varchar(255) NOT NULL,
            `end_ip` varchar(255) NOT NULL,
            `subnet` varchar(255) NOT NULL DEFAULT '/24',
            `description` text DEFAULT NULL,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `created_at` timestamp NULL DEFAULT NULL,
            `updated_at` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `queue_ip_ranges_queue_name_index` (`queue_name`),
            KEY `queue_ip_ranges_is_active_index` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        Schema::create('queue_ips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('queue_ip_range_id')->constrained('queue_ip_ranges')->cascadeOnDelete();
            $table->string('ip', 45)->index();
            $table->string('end_ip', 45)->nullable();
            $table->string('node', 200)->nullable();
            $table->string('name', 200)->nullable();
            $table->string('status', 200)->nullable();
            $table->bigInteger('vm_id')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('queue_ips');
    }
};
