# IP Generation System

Sistem ini memungkinkan Anda untuk menghasilkan alamat IP dari tabel `queue_ip_ranges` dan mengelolanya dengan mudah.

## Fitur Utama

1. **Generate IP dari Range**: Mengonversi range IP (contoh: 10.130.0.21-10.130.0.24) menjadi IP individual
2. **Manajemen IP**: Assign/release IP ke VM
3. **Statistik**: Melihat penggunaan IP dalam setiap range
4. **API Endpoints**: REST API untuk integrasi dengan sistem lain

## Cara Penggunaan

### 1. Menggunakan Artisan Command

#### Generate IP untuk Range Spesifik
```bash
php artisan queue:generate-ips --range=37
```

#### Generate IP untuk Semua Range Aktif
```bash
php artisan queue:generate-ips --all
```

#### Generate dengan Clear Existing IPs
```bash
php artisan queue:generate-ips --range=37 --clear
```

#### Generate dengan Tampilkan Statistik
```bash
php artisan queue:generate-ips --range=37 --stats
```

### 2. Menggunakan API Endpoints

#### Generate IP untuk Range Spesifik
```bash
POST /api/ip-generation/ranges/{rangeId}/generate
Content-Type: application/json

{
    "clear_existing": false
}
```

#### Generate IP untuk Semua Range
```bash
POST /api/ip-generation/ranges/generate-all
Content-Type: application/json

{
    "clear_existing": false
}
```

#### Lihat Semua Range dengan Statistik
```bash
GET /api/ip-generation/ranges
```

#### Lihat IP yang Tersedia dalam Range
```bash
GET /api/ip-generation/ranges/{rangeId}/available-ips
```

#### Lihat Semua IP dalam Range
```bash
GET /api/ip-generation/ranges/{rangeId}/ips
```

#### Lihat Statistik Range
```bash
GET /api/ip-generation/ranges/{rangeId}/statistics
```

#### Assign IP ke VM
```bash
POST /api/ip-generation/assign
Content-Type: application/json

{
    "ip": "10.130.0.21",
    "vm_id": 123,
    "status": "assigned"
}
```

#### Release IP dari VM
```bash
POST /api/ip-generation/release
Content-Type: application/json

{
    "ip": "10.130.0.21"
}
```

## Contoh Data

Berdasarkan data yang Anda berikan:

### Range 37: dev queue range 1
- Start IP: 10.130.0.21
- End IP: 10.130.0.24
- Generated IPs: 10.130.0.21, 10.130.0.22, 10.130.0.23, 10.130.0.24

### Range 38: dev queue range 2
- Start IP: 10.130.0.35
- End IP: 10.130.0.44
- Generated IPs: 10.130.0.35, 10.130.0.36, ..., 10.130.0.44

### Range 39: dev queue range 3
- Start IP: 10.130.0.45
- End IP: 10.130.0.54
- Generated IPs: 10.130.0.45, 10.130.0.46, ..., 10.130.0.54

## Struktur Database

### queue_ip_ranges
- `id`: Primary key
- `queue_name`: Nama range
- `start_ip`: IP awal
- `end_ip`: IP akhir
- `subnet`: Subnet mask
- `is_active`: Status aktif

### queue_ips
- `id`: Primary key
- `queue_ip_range_id`: Foreign key ke queue_ip_ranges
- `ip`: Alamat IP individual
- `end_ip`: Subnet mask
- `node`: Nama node (opsional)
- `name`: Nama IP (opsional)
- `status`: Status IP (available, assigned, in_use, reserved)
- `vm_id`: ID VM yang menggunakan IP ini

## Response Format

Semua API endpoint mengembalikan response dalam format:

```json
{
    "success": true,
    "message": "Success message",
    "data": {
        // Response data
    }
}
```

Untuk error:
```json
{
    "success": false,
    "message": "Error message",
    "error": "Detailed error information"
}
```
