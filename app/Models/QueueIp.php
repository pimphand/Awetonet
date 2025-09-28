<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueIp extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'queue_ips';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'queue_ip_range_id',
        'ip',
        'end_ip',
        'node',
        'name',
        'status',
        'vm_id',
        'is_vm_active',
        'last_vm_sync',
        'vm_detected_at',
        'vm_sync_history',
        'vm_status_last_seen',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vm_id' => 'integer',
            'is_vm_active' => 'boolean',
            'last_vm_sync' => 'datetime',
            'vm_detected_at' => 'datetime',
            'vm_sync_history' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the parent IP range.
     */
    public function range(): BelongsTo
    {
        return $this->belongsTo(QueueIpRange::class, 'queue_ip_range_id');
    }

    /**
     * Mark IP as active in VM
     */
    public function markAsVmActive(array $vmData = []): void
    {
        $this->update([
            'is_vm_active' => true,
            'last_vm_sync' => now(),
            'vm_status_last_seen' => $vmData['status'] ?? null,
            'vm_detected_at' => $this->vm_detected_at ?? now(),
            'vm_sync_history' => $this->addToSyncHistory($vmData),
        ]);
    }

    /**
     * Mark IP as inactive in VM
     */
    public function markAsVmInactive(): void
    {
        $this->update([
            'is_vm_active' => false,
            'last_vm_sync' => now(),
            'vm_status_last_seen' => 'inactive',
            'vm_sync_history' => $this->addToSyncHistory(['status' => 'inactive']),
        ]);
    }

    /**
     * Add entry to sync history
     */
    private function addToSyncHistory(array $vmData): array
    {
        $history = $this->vm_sync_history ?? [];

        $history[] = [
            'timestamp' => now()->toISOString(),
            'vm_data' => $vmData,
            'action' => $vmData['status'] === 'inactive' ? 'deactivated' : 'updated',
        ];

        // Keep only last 10 entries to prevent unlimited growth
        return array_slice($history, -10);
    }

    /**
     * Check if IP has been synced recently
     */
    public function isRecentlySynced(int $minutes = 5): bool
    {
        if (!$this->last_vm_sync) {
            return false;
        }

        return $this->last_vm_sync->diffInMinutes(now()) <= $minutes;
    }

    /**
     * Get VM sync history summary
     */
    public function getSyncHistorySummary(): array
    {
        $history = $this->vm_sync_history ?? [];

        return [
            'total_syncs' => count($history),
            'last_sync' => $this->last_vm_sync?->toISOString(),
            'vm_detected_at' => $this->vm_detected_at?->toISOString(),
            'is_active' => $this->is_vm_active,
            'status_last_seen' => $this->vm_status_last_seen,
            'recent_changes' => array_slice($history, -3), // Last 3 changes
        ];
    }
}
