# Queue IPs Update Guide

Script untuk mengupdate tabel `queue_ips` dengan data dari API Awetonet.

## Fitur

- ✅ Fetch data dari API `https://dev.awetonet.io/api/list-ips`
- ✅ Update record berdasarkan IP address
- ✅ Support dry-run mode untuk testing
- ✅ Support update IP tertentu saja
- ✅ Skip update jika baru saja di-sync (kecuali dengan --force)
- ✅ Logging untuk monitoring
- ✅ Transaction support untuk data integrity

## Cara Penggunaan

### 1. Menggunakan Artisan Command (Recommended)

```bash
# Update semua IP
php artisan queue-ips:update-from-api

# Dry run (tidak ada perubahan)
php artisan queue-ips:update-from-api --dry-run

# Update IP tertentu saja
php artisan queue-ips:update-from-api --ip=10.130.0.25

# Force update (skip recent sync check)
php artisan queue-ips:update-from-api --force

# Kombinasi options
php artisan queue-ips:update-from-api --dry-run --ip=10.130.0.25
```

### 2. Menggunakan Script Langsung

```bash
# Update semua IP
php scripts/update_queue_ips.php

# Dry run
php scripts/update_queue_ips.php --dry-run

# Update IP tertentu
php scripts/update_queue_ips.php --ip=10.130.0.25

# Force update
php scripts/update_queue_ips.php --force

# Lihat help
php scripts/update_queue_ips.php --help
```

## Konfigurasi

Tambahkan konfigurasi berikut ke `.env`:

```env
# Awetonet API Configuration
AWETONET_BASE_URL=https://dev.awetonet.io
AWETONET_TIMEOUT=30
```

## Mapping Data

API Response → Database Fields:

| API Field | Database Field | Keterangan |
|-----------|----------------|------------|
| `ip` | `ip` | Primary key untuk matching |
| `node` | `node` | Node name |
| `name` | `name` | VM name |
| `status` | `status` | VM status (running/stopped) |
| `vmid` | `vm_id` | VM ID |

## Logika Update

1. **Find by IP**: Mencari record berdasarkan IP address
2. **Create if not exists**: Jika tidak ada, buat record baru
3. **Check recent sync**: Skip jika baru saja di-sync (5 menit terakhir)
4. **Update fields**: Update node, name, status, vm_id
5. **VM Status**: 
   - Jika status = 'running' → mark as VM active
   - Jika status ≠ 'running' → mark as VM inactive

## Output Example

```
Starting queue_ips update from Awetonet API...
Fetched 45 VM records from API
Updated IP: 10.130.0.25 - Node: dev4, Name: dev1, Status: running
Updated IP: 10.130.0.65 - Node: dev4, Name: redis, Status: running
Skipping IP 10.130.0.76 - recently synced
Transaction committed successfully

Update Results:
┌─────────┬───────┐
│ Action  │ Count │
├─────────┼───────┤
│ Updated │    42 │
│ Created │     3 │
│ Skipped │     0 │
│ Errors  │     0 │
└─────────┴───────┘
```

## Error Handling

- ✅ API timeout handling
- ✅ Network error handling  
- ✅ Database transaction rollback
- ✅ Detailed error logging
- ✅ Graceful failure handling

## Monitoring

Logs tersimpan di `storage/logs/laravel.log` dengan level:
- `info`: Successful operations
- `warning`: API issues, skipped records
- `error`: Failed operations, exceptions

## Scheduling (Optional)

Untuk auto-update, tambahkan ke `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Update queue IPs setiap 10 menit
    $schedule->command('queue-ips:update-from-api')
             ->everyTenMinutes()
             ->withoutOverlapping();
}
```

## Troubleshooting

### API tidak accessible
```bash
# Test API connectivity
curl https://dev.awetonet.io/api/list-ips
```

### Database connection issues
```bash
# Test database connection
php artisan tinker
>>> DB::connection()->getPdo();
```

### Permission issues
```bash
# Pastikan script executable
chmod +x scripts/update_queue_ips.php
```
