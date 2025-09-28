# VM Flagging System

Sistem flagging VM memungkinkan Anda untuk menandai dan melacak IP yang sedang digunakan oleh VM secara real-time. Sistem ini menyimpan data VM dan membandingkan dengan data yang sudah ada, kemudian menambahkan flagging di tabel `queue_ips`.

## Fitur Flagging

### 1. **Field Flagging Baru**
- `is_vm_active`: Flag apakah IP sedang digunakan VM (boolean)
- `last_vm_sync`: Timestamp terakhir sync dengan VM data
- `vm_detected_at`: Kapan VM pertama kali terdeteksi menggunakan IP ini
- `vm_sync_history`: History perubahan data VM (JSON array)
- `vm_status_last_seen`: Status VM terakhir yang terlihat

### 2. **Auto Flagging Logic**
- **Flag Active**: IP ditemukan di VM data → `is_vm_active = true`
- **Flag Inactive**: IP tidak ditemukan di VM data tapi sebelumnya active → `is_vm_active = false`
- **History Tracking**: Semua perubahan dicatat dalam `vm_sync_history`

### 3. **Smart Comparison**
- Membandingkan data existing dengan VM data dari API
- Update hanya jika ada perubahan data
- Flagging otomatis berdasarkan status VM

## Cara Penggunaan

### 1. Sync dengan Flagging

#### Command Line:
```bash
# Sync semua IP dengan flagging
php artisan queue:sync-vm-data

# Sync dengan dry-run untuk test
php artisan queue:sync-vm-data --dry-run
```

#### Output dengan Flagging:
```
✅ Sync completed successfully

┌─────────────────┬───────┐
│ Metric          │ Value │
├─────────────────┼───────┤
│ Total VMs       │ 45    │
│ Updated IPs     │ 12    │
│ Flagged Active  │ 8     │
│ Flagged Inactive│ 2     │
│ New IPs         │ 3     │
│ Dry Run         │ No    │
└─────────────────┴───────┘

🟢 Flagged as Active:
┌─────────────┬──────────┬────────┬───────┬─────────────────────────────────┬─────────┐
│ IP          │ Range ID │ VM ID  │ Node  │ Name                            │ Status  │
├─────────────┼──────────┼────────┼───────┼─────────────────────────────────┼─────────┤
│ 10.130.0.21 │ 37       │ 1009   │ dev1  │ queue-dwiki-dev1-ip-21         │ running │
│ 10.130.0.22 │ 37       │ 1011   │ dev1  │ queue-dwiki-dev1-ip-22         │ running │
│ 10.130.0.76 │ 38       │ 574    │ dev4  │ rabbit2                        │ running │
└─────────────┴──────────┴────────┴───────┴─────────────────────────────────┴─────────┘

🔴 Flagged as Inactive:
┌─────────────┬──────────┬───────────┬──────────┬──────────┬──────────┐
│ IP          │ Range ID │ Old VM ID │ Old Node │ Old Name │ Old Status│
├─────────────┼──────────┼───────────┼──────────┼──────────┼──────────┤
│ 10.130.0.23 │ 37       │ 1012      │ dev1     │ test-vm  │ stopped  │
│ 10.130.0.24 │ 37       │ 1013      │ dev1     │ old-vm   │ stopped  │
└─────────────┴──────────┴───────────┼──────────┼──────────┼──────────┘
```

### 2. Lihat Statistik Flagging

#### API Endpoint:
```bash
GET /api/ip-generation/flagging-statistics
```

#### Response:
```json
{
    "success": true,
    "data": {
        "overview": {
            "total_ips": 24,
            "active_vm_ips": 15,
            "inactive_vm_ips": 9,
            "never_synced": 0,
            "recently_synced": 15,
            "utilization_percentage": 62.5
        },
        "by_range": [
            {
                "range_id": 37,
                "range_name": "dev queue range 1",
                "total_ips": 4,
                "active_vm_ips": 3,
                "inactive_vm_ips": 1,
                "utilization_percentage": 75.0
            },
            {
                "range_id": 38,
                "range_name": "dev queue range 2",
                "total_ips": 10,
                "active_vm_ips": 7,
                "inactive_vm_ips": 3,
                "utilization_percentage": 70.0
            }
        ],
        "status_distribution": {
            "running": 12,
            "stopped": 3,
            "inactive": 9
        }
    }
}
```

### 3. Lihat IP dengan Flagging Info

#### API Endpoint:
```bash
GET /api/ip-generation/ips-with-flagging?range_id=37
```

#### Response:
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "ip": "10.130.0.21",
            "range_id": 37,
            "range_name": "dev queue range 1",
            "vm_id": 1009,
            "node": "dev1",
            "name": "queue-dwiki-dev1-ip-21",
            "status": "running",
            "is_vm_active": true,
            "last_vm_sync": "2025-09-27T18:52:33.000000Z",
            "vm_detected_at": "2025-09-27T18:52:33.000000Z",
            "vm_status_last_seen": "running",
            "sync_history_summary": {
                "total_syncs": 3,
                "last_sync": "2025-09-27T18:52:33.000000Z",
                "vm_detected_at": "2025-09-27T18:52:33.000000Z",
                "is_active": true,
                "status_last_seen": "running",
                "recent_changes": [
                    {
                        "timestamp": "2025-09-27T18:52:33.000000Z",
                        "vm_data": {
                            "vmid": 1009,
                            "node": "dev1",
                            "name": "queue-dwiki-dev1-ip-21",
                            "status": "running"
                        },
                        "action": "updated"
                    }
                ]
            },
            "is_recently_synced": true
        }
    ],
    "count": 1
}
```

## Model Methods

### QueueIp Model Methods:

#### 1. Mark as VM Active
```php
$queueIp->markAsVmActive([
    'vmid' => 1009,
    'node' => 'dev1',
    'name' => 'queue-dwiki-dev1-ip-21',
    'status' => 'running'
]);
```

#### 2. Mark as VM Inactive
```php
$queueIp->markAsVmInactive();
```

#### 3. Check if Recently Synced
```php
$isRecent = $queueIp->isRecentlySynced(5); // 5 minutes
```

#### 4. Get Sync History Summary
```php
$summary = $queueIp->getSyncHistorySummary();
```

## Database Schema

### Field Flagging Baru:
```sql
ALTER TABLE queue_ips ADD COLUMN is_vm_active BOOLEAN DEFAULT FALSE;
ALTER TABLE queue_ips ADD COLUMN last_vm_sync TIMESTAMP NULL;
ALTER TABLE queue_ips ADD COLUMN vm_detected_at TIMESTAMP NULL;
ALTER TABLE queue_ips ADD COLUMN vm_sync_history JSON NULL;
ALTER TABLE queue_ips ADD COLUMN vm_status_last_seen VARCHAR(200) NULL;

-- Indexes untuk performa
CREATE INDEX idx_queue_ips_is_vm_active ON queue_ips(is_vm_active);
CREATE INDEX idx_queue_ips_last_vm_sync ON queue_ips(last_vm_sync);
```

## Monitoring dan Alerting

### 1. Query IP yang Belum Sync
```sql
SELECT * FROM queue_ips 
WHERE last_vm_sync IS NULL 
   OR last_vm_sync < NOW() - INTERVAL 10 MINUTE;
```

### 2. Query IP dengan Status Tidak Konsisten
```sql
SELECT * FROM queue_ips 
WHERE is_vm_active = TRUE 
  AND vm_status_last_seen = 'stopped';
```

### 3. Query IP yang Sering Berubah Status
```sql
SELECT ip, 
       JSON_LENGTH(vm_sync_history) as change_count,
       vm_sync_history
FROM queue_ips 
WHERE JSON_LENGTH(vm_sync_history) > 5;
```

## Best Practices

### 1. **Scheduling Sync**
```php
// Di app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    // Sync setiap 2 menit untuk real-time flagging
    $schedule->command('queue:sync-vm-data')
             ->everyTwoMinutes()
             ->withoutOverlapping();
}
```

### 2. **Monitoring Logs**
```bash
# Monitor sync activity
tail -f storage/logs/laravel.log | grep "IP sync completed with flagging"
```

### 3. **Alerting**
```php
// Alert jika banyak IP yang tidak sync
$staleIps = QueueIp::where('last_vm_sync', '<', now()->subMinutes(10))->count();
if ($staleIps > 5) {
    // Send alert
}
```

## Troubleshooting

### 1. **IP Tidak Ter-flag**
- Cek apakah IP ada di API response
- Verifikasi format IP valid
- Cek log untuk error

### 2. **History Tidak Update**
- Pastikan field `vm_sync_history` tidak null
- Cek JSON format valid
- Monitor memory usage untuk large history

### 3. **Performance Issues**
- Gunakan index yang sudah dibuat
- Batasi query dengan pagination
- Monitor database performance

Sistem flagging ini memberikan visibilitas penuh terhadap status IP dan VM, memungkinkan monitoring real-time dan alerting otomatis untuk infrastruktur Anda.
