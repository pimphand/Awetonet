# VM Data Synchronization System

Sistem ini memungkinkan Anda untuk melakukan sinkronisasi data IP dengan informasi VM dari API external `https://dev.awetonet.io/api/list-ips`. Sistem akan secara otomatis mengupdate database dengan informasi VM seperti `vmid`, `node`, `status`, dan `name` berdasarkan data yang sedang berjalan.

## Fitur Utama

1. **Sync IP dengan VM Data**: Sinkronisasi otomatis data IP dengan informasi VM dari API
2. **Cek IP Usage**: Mengecek apakah IP sedang digunakan oleh VM
3. **Update Spesifik**: Update IP tertentu dengan data VM
4. **Comparison**: Membandingkan data database dengan data VM
5. **Dry Run Mode**: Mode testing tanpa mengubah data

## Konfigurasi

Tambahkan konfigurasi berikut di file `.env`:

```env
VM_API_URL=https://dev.awetonet.io/api/list-ips
VM_API_TIMEOUT=30
```

## Cara Penggunaan

### 1. Menggunakan Artisan Command

#### Sync Semua IP dengan VM Data
```bash
php artisan queue:sync-vm-data
```

#### Sync dengan Dry Run (Testing)
```bash
php artisan queue:sync-vm-data --dry-run
```

#### Sync IP Spesifik
```bash
php artisan queue:sync-vm-data --ip=10.130.0.21
```

#### Sync IP Spesifik dengan Dry Run
```bash
php artisan queue:sync-vm-data --ip=10.130.0.21 --dry-run
```

#### Cek Semua IP Usage (Tanpa Update)
```bash
php artisan queue:sync-vm-data --check-only
```

#### Lihat Perbandingan Database vs VM Data
```bash
php artisan queue:sync-vm-data --comparison
```

### 2. Menggunakan API Endpoints

#### Sync Semua IP dengan VM Data
```bash
POST /api/ip-generation/sync-vm-data
Content-Type: application/json

{
    "dry_run": false
}
```

#### Cek IP Usage Spesifik
```bash
POST /api/ip-generation/check-ip-usage
Content-Type: application/json

{
    "ip": "10.130.0.21"
}
```

#### Update IP Spesifik dengan VM Data
```bash
POST /api/ip-generation/update-ip-vm-data
Content-Type: application/json

{
    "ip": "10.130.0.21",
    "dry_run": false
}
```

#### Lihat Semua IP yang Digunakan VM
```bash
GET /api/ip-generation/used-ips
```

#### Lihat Perbandingan Database vs VM Data
```bash
GET /api/ip-generation/comparison
```

## Contoh Data API

Berdasarkan data dari [https://dev.awetonet.io/api/list-ips](https://dev.awetonet.io/api/list-ips), sistem akan memproses data seperti:

```json
{
    "success": true,
    "data": [
        {
            "node": "dev4",
            "vmid": 574,
            "name": "rabbit2",
            "status": "running",
            "ip": "10.130.0.76"
        },
        {
            "node": "dev4",
            "vmid": 619,
            "name": "queue1",
            "status": "running",
            "ip": "10.130.0.121"
        }
    ],
    "is_ip_available": true
}
```

## Response Format

### Sync Response
```json
{
    "success": true,
    "message": "IP sync completed successfully",
    "data": {
        "total_vms": 45,
        "updated_ips": 12,
        "new_ips": 3,
        "errors": [],
        "dry_run": false,
        "details": {
            "updated_ips": [
                {
                    "ip": "10.130.0.21",
                    "range_id": 37,
                    "old_data": {
                        "vm_id": null,
                        "node": null,
                        "name": null,
                        "status": "available"
                    },
                    "new_data": {
                        "vmid": 1009,
                        "node": "dev1",
                        "name": "queue-dwiki-dev1-ip-21",
                        "status": "running"
                    }
                }
            ],
            "new_ips": [
                {
                    "ip": "10.130.0.254",
                    "vm_data": {
                        "vmid": 504,
                        "node": "dev4",
                        "name": "dev-db1",
                        "status": "running"
                    }
                }
            ]
        }
    }
}
```

### Check IP Usage Response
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

### Comparison Response
```json
{
    "success": true,
    "data": {
        "database_ips": [
            {
                "ip": "10.130.0.21",
                "range_id": 37,
                "range_name": "dev queue range 1",
                "vm_id": 1009,
                "node": "dev1",
                "name": "queue-dwiki-dev1-ip-21",
                "status": "running",
                "is_used_by_vm": true,
                "vm_data": {
                    "ip": "10.130.0.21",
                    "vmid": 1009,
                    "node": "dev1",
                    "name": "queue-dwiki-dev1-ip-21",
                    "status": "running"
                }
            }
        ],
        "vm_only_ips": [
            {
                "ip": "10.130.0.254",
                "vmid": 504,
                "node": "dev4",
                "name": "dev-db1",
                "status": "running"
            }
        ],
        "statistics": {
            "total_database_ips": 24,
            "total_vm_ips": 45,
            "ips_in_both": 21,
            "ips_only_in_database": 3,
            "ips_only_in_vm": 24
        }
    }
}
```

## Logging

Sistem akan mencatat semua aktivitas sync di file log Laravel:

```php
// Contoh log entries
[2025-01-XX XX:XX:XX] local.INFO: Fetching VM data from API {"url":"https://dev.awetonet.io/api/list-ips"}
[2025-01-XX XX:XX:XX] local.INFO: Successfully fetched VM data {"count":45,"is_ip_available":true}
[2025-01-XX XX:XX:XX] local.INFO: IP sync completed {"updated_ips":12,"new_ips":3,"dry_run":false}
```

## Error Handling

Sistem menangani berbagai jenis error:

1. **API Connection Error**: Timeout atau koneksi gagal
2. **Invalid Response**: Format data tidak sesuai
3. **Database Error**: Error saat update database
4. **Validation Error**: IP format tidak valid

## Best Practices

1. **Gunakan Dry Run**: Selalu test dengan `--dry-run` sebelum sync real
2. **Monitor Logs**: Perhatikan log untuk error atau warning
3. **Regular Sync**: Jadwalkan sync berkala untuk data yang selalu up-to-date
4. **Backup**: Backup database sebelum sync massal

## Scheduling

Untuk sync otomatis, tambahkan di `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Sync setiap 5 menit
    $schedule->command('queue:sync-vm-data')
             ->everyFiveMinutes()
             ->withoutOverlapping();
    
    // Sync dengan dry-run setiap jam untuk monitoring
    $schedule->command('queue:sync-vm-data --dry-run')
             ->hourly()
             ->withoutOverlapping();
}
```

## Monitoring

Gunakan endpoint comparison untuk monitoring:

```bash
# Cek perbandingan data
GET /api/ip-generation/comparison

# Lihat IP yang digunakan VM
GET /api/ip-generation/used-ips
```

Sistem ini memastikan data IP Anda selalu sinkron dengan status VM yang sedang berjalan di infrastruktur Anda.
