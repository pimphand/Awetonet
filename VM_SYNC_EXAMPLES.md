# VM Sync - Contoh Penggunaan

## Contoh 1: Sync IP 10.130.0.21

Berdasarkan data dari API, IP `10.130.0.21` sedang digunakan oleh VM dengan detail:
- VM ID: 1009
- Node: dev1  
- Name: queue-dwiki-dev1-ip-21
- Status: running

### Command Line:
```bash
php artisan queue:sync-vm-data --ip=10.130.0.21 --dry-run
```

### Output:
```
Syncing IP: 10.130.0.21
⚠️  Running in DRY-RUN mode - no changes will be made
✅ Would update IP with VM data

┌─────────────────┬─────────────────────────────────────┐
│ Property        │ Value                               │
├─────────────────┼─────────────────────────────────────┤
│ IP              │ 10.130.0.21                        │
│ Range ID        │ 37                                 │
│ VM ID           │ 1009                               │
│ Node            │ dev1                               │
│ Name            │ queue-dwiki-dev1-ip-21             │
│ Status          │ running                            │
└─────────────────┴─────────────────────────────────────┘
```

### API Call:
```bash
POST /api/ip-generation/update-ip-vm-data
Content-Type: application/json

{
    "ip": "10.130.0.21",
    "dry_run": true
}
```

### Response:
```json
{
    "success": true,
    "message": "Would update IP with VM data",
    "data": {
        "ip": "10.130.0.21",
        "updated": true,
        "vm_data": {
            "vmid": 1009,
            "node": "dev1",
            "name": "queue-dwiki-dev1-ip-21",
            "status": "running"
        },
        "range_id": 37
    }
}
```

## Contoh 2: Sync Semua IP dengan Dry Run

### Command Line:
```bash
php artisan queue:sync-vm-data --dry-run
```

### Output:
```
Syncing all IPs with VM data...
⚠️  Running in DRY-RUN mode - no changes will be made
✅ Sync completed successfully

┌─────────────────┬───────┐
│ Metric          │ Value │
├─────────────────┼───────┤
│ Total VMs       │ 45    │
│ Updated IPs     │ 12    │
│ New IPs         │ 3     │
│ Dry Run         │ Yes   │
└─────────────────┴───────┘

📋 Updated IPs:
┌─────────────┬──────────┬───────────┬───────────┬────────┬─────────────────────────────────┬─────────┐
│ IP          │ Range ID │ Old VM ID │ New VM ID │ Node   │ Name                            │ Status  │
├─────────────┼──────────┼───────────┼───────────┼────────┼─────────────────────────────────┼─────────┤
│ 10.130.0.21 │ 37       │ null      │ 1009      │ dev1   │ queue-dwiki-dev1-ip-21         │ running │
│ 10.130.0.22 │ 37       │ null      │ 1011      │ dev1   │ queue-dwiki-dev1-ip-22         │ running │
│ 10.130.0.25 │ 37       │ null      │ 639       │ dev4   │ dev1                           │ running │
│ 10.130.0.76 │ 38       │ null      │ 574       │ dev4   │ rabbit2                        │ running │
│ 10.130.0.121│ 38       │ null      │ 619       │ dev4   │ queue1                         │ running │
└─────────────┴──────────┴───────────┴───────────┴────────┴─────────────────────────────────┴─────────┘

⚠️  IPs used by VMs but not in database:
┌─────────────┬────────┬───────┬──────────┬─────────┐
│ IP          │ VM ID  │ Node  │ Name     │ Status  │
├─────────────┼────────┼───────┼──────────┼─────────┤
│ 10.130.0.254│ 504    │ dev4  │ dev-db1  │ running │
│ 10.130.0.3  │ 501    │ dev4  │ maxscale │ stopped │
│ 10.130.0.20 │ 518    │ dev5  │ openvpn  │ running │
└─────────────┴────────┴───────┴──────────┴─────────┘
```

## Contoh 3: Cek IP Usage

### Command Line:
```bash
php artisan queue:sync-vm-data --check-only
```

### Output:
```
Checking all IPs usage...
✅ Found 45 IPs being used by VMs

┌─────────────┬────────┬───────┬─────────────────────────────────┬─────────┐
│ IP          │ VM ID  │ Node  │ Name                            │ Status  │
├─────────────┼────────┼───────┼─────────────────────────────────┼─────────┤
│ 10.130.0.254│ 504    │ dev4  │ dev-db1                         │ running │
│ 10.130.0.3  │ 501    │ dev4  │ maxscale                        │ stopped │
│ 10.130.0.121│ 619    │ dev4  │ queue1                          │ running │
│ 10.130.0.76 │ 574    │ dev4  │ rabbit2                         │ running │
│ 10.130.0.146│ 644    │ dev4  │ watchdog                        │ running │
│ 10.130.0.65 │ 563    │ dev4  │ redis                           │ running │
│ 10.130.0.21 │ 1009   │ dev1  │ queue-dwiki-dev1-ip-21         │ running │
│ 10.130.0.22 │ 1011   │ dev1  │ queue-dwiki-dev1-ip-22         │ running │
│ 10.130.0.25 │ 639    │ dev4  │ dev1                            │ running │
│ 10.130.0.41 │ 1012   │ dev1  │ queue-dwiki-testing-dev-test-ip2│ running │
└─────────────┴────────┴───────┴─────────────────────────────────┴─────────┘
```

## Contoh 4: Comparison Database vs VM Data

### Command Line:
```bash
php artisan queue:sync-vm-data --comparison
```

### Output:
```
Comparing database IPs with VM data...
📊 Comparison Results:

┌─────────────────────────┬───────┐
│ Metric                  │ Count │
├─────────────────────────┼───────┤
│ Total Database IPs      │ 24    │
│ Total VM IPs            │ 45    │
│ IPs in Both             │ 21    │
│ IPs Only in Database    │ 3     │
│ IPs Only in VM Data     │ 24    │
└─────────────────────────┴───────┘

🔗 IPs found in both database and VM data:
┌─────────────┬─────────────────┬───────────┬────────┬──────────────┬─────────┐
│ IP          │ Range           │ DB VM ID  │ VM ID  │ DB Status    │ VM Status│
├─────────────┼─────────────────┼───────────┼────────┼──────────────┼─────────┤
│ 10.130.0.21 │ dev queue range 1│ 1009     │ 1009   │ running      │ running │
│ 10.130.0.22 │ dev queue range 1│ 1011     │ 1011   │ running      │ running │
│ 10.130.0.25 │ dev queue range 1│ 639      │ 639    │ running      │ running │
│ 10.130.0.76 │ dev queue range 2│ 574      │ 574    │ running      │ running │
│ 10.130.0.121│ dev queue range 2│ 619      │ 619    │ running      │ running │
└─────────────┴─────────────────┴───────────┴────────┼──────────────┼─────────┘

⚠️  IPs only in VM data (not in database):
┌─────────────┬────────┬───────┬──────────┬─────────┐
│ IP          │ VM ID  │ Node  │ Name     │ Status  │
├─────────────┼────────┼───────┼──────────┼─────────┤
│ 10.130.0.254│ 504    │ dev4  │ dev-db1  │ running │
│ 10.130.0.3  │ 501    │ dev4  │ maxscale │ stopped │
│ 10.130.0.20 │ 518    │ dev5  │ openvpn  │ running │
│ 10.130.0.13 │ 511    │ dev5  │ dev-wd1  │ running │
│ 10.130.0.55 │ 553    │ dev5  │ kong1    │ running │
└─────────────┴────────┴───────┴──────────┴─────────┘
```

## Contoh 5: API Endpoints

### Cek IP Usage via API:
```bash
curl -X POST http://localhost/api/ip-generation/check-ip-usage \
  -H "Content-Type: application/json" \
  -d '{"ip": "10.130.0.21"}'
```

### Response:
```json
{
    "success": true,
    "data": {
        "ip": "10.130.0.21",
        "is_used": true,
        "vm_data": {
            "vmid": 1009,
            "node": "dev1",
            "name": "queue-dwiki-dev1-ip-21",
            "status": "running"
        }
    }
}
```

### Sync All IPs via API:
```bash
curl -X POST http://localhost/api/ip-generation/sync-vm-data \
  -H "Content-Type: application/json" \
  -d '{"dry_run": false}'
```

### Get Comparison via API:
```bash
curl -X GET http://localhost/api/ip-generation/comparison
```

## Contoh 6: Scheduling untuk Auto Sync

Tambahkan di `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Sync setiap 5 menit
    $schedule->command('queue:sync-vm-data')
             ->everyFiveMinutes()
             ->withoutOverlapping()
             ->appendOutputTo(storage_path('logs/vm-sync.log'));
    
    // Monitoring setiap jam
    $schedule->command('queue:sync-vm-data --comparison')
             ->hourly()
             ->appendOutputTo(storage_path('logs/vm-comparison.log'));
}
```

## Contoh 7: Error Handling

### API Connection Error:
```
Error: API request failed with status: 500
```

### Invalid IP Format:
```bash
curl -X POST http://localhost/api/ip-generation/check-ip-usage \
  -H "Content-Type: application/json" \
  -d '{"ip": "invalid-ip"}'
```

### Response:
```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "ip": ["The ip must be a valid IP address."]
    }
}
```

Sistem ini memberikan fleksibilitas penuh untuk mengelola dan memantau sinkronisasi data IP dengan informasi VM secara real-time.
