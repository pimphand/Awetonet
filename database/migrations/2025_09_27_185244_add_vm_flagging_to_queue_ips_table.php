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
        Schema::table('queue_ips', function (Blueprint $table) {
            // Add flagging fields for VM synchronization
            $table->boolean('is_vm_active')->default(false)->comment('Flag if IP is currently used by VM');
            $table->timestamp('last_vm_sync')->nullable()->comment('Last time VM data was synced');
            $table->timestamp('vm_detected_at')->nullable()->comment('When VM was first detected using this IP');
            $table->json('vm_sync_history')->nullable()->comment('History of VM data changes');
            $table->string('vm_status_last_seen')->nullable()->comment('Last known VM status');

            // Add indexes for better performance
            $table->index('is_vm_active');
            $table->index('last_vm_sync');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('queue_ips', function (Blueprint $table) {
            $table->dropIndex(['is_vm_active']);
            $table->dropIndex(['last_vm_sync']);
            $table->dropColumn([
                'is_vm_active',
                'last_vm_sync',
                'vm_detected_at',
                'vm_sync_history',
                'vm_status_last_seen'
            ]);
        });
    }
};
