# License Manager System

Sistem manajemen lisensi aplikasi dengan PHP Native + Dashboard Admin bergaya Filament.

## Fitur

- **API Lisensi** - Aktivasi, validasi, deaktivasi, cek status
- **Dashboard Admin** - UI modern bergaya Filament (Tailwind CSS)
- **Durasi Waktu** - Trial (7 hari), Monthly (30), Quarterly (90), Yearly (365), Lifetime
- **Multi Device** - Support aktivasi di beberapa perangkat
- **Activity Log** - Pencatatan semua aktivitas lisensi

## Instalasi

1. Import database:
```bash
mysql -u root -p < database/schema.sql
```

2. Konfigurasi database di `config/database.php`

3. Konfigurasi aplikasi di `config/app.php`:
   - Set `APP_URL` sesuai domain
   - Ganti `API_SECRET_KEY`

4. Akses admin: `http://domain/admin/login.php`
   - Username: `admin`
   - Password: `password`

## API Endpoints

Semua request API memerlukan header `X-Api-Key`.

### POST /api/activate
Aktivasi lisensi di device baru.
```json
{
    "license_key": "LIC-XXXX-XXXX-XXXX-XXXX",
    "hardware_id": "unique-device-id",
    "device_name": "PC Kantor"
}
```

### POST /api/validate
Validasi lisensi masih aktif (cek berkala dari client).
```json
{
    "license_key": "LIC-XXXX-XXXX-XXXX-XXXX",
    "hardware_id": "unique-device-id"
}
```

### POST /api/deactivate
Nonaktifkan device dari lisensi.
```json
{
    "license_key": "LIC-XXXX-XXXX-XXXX-XXXX",
    "hardware_id": "unique-device-id"
}
```

### GET /api/check?license_key=XXX
Cek info lengkap lisensi.

## Struktur

```
LisensiKey/
├── api/               # API endpoints
│   ├── index.php      # Router
│   ├── activate.php   # Aktivasi
│   ├── validate.php   # Validasi
│   ├── deactivate.php # Deaktivasi
│   └── check.php      # Cek status
├── admin/             # Dashboard admin
│   ├── includes/      # Header & footer
│   ├── index.php      # Dashboard
│   ├── licenses.php   # CRUD lisensi
│   ├── products.php   # Manajemen produk
│   ├── logs.php       # Activity log
│   └── settings.php   # Pengaturan
├── config/            # Konfigurasi
├── database/          # SQL schema
└── helpers/           # Helper functions
```

## Durasi Lisensi

| Tipe      | Durasi    |
|-----------|-----------|
| Trial     | 7 hari    |
| Monthly   | 30 hari   |
| Quarterly | 90 hari   |
| Yearly    | 365 hari  |
| Lifetime  | ~100 tahun |
