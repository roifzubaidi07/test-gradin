# Laravel Courier API

REST API untuk master data Kurir (Courier) tanpa UI. Dibangun dengan Laravel 12.

## Requirements

- PHP 8.2+
- Composer
- MySQL 8.0+ (recommended) atau SQLite

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

### Database (MySQL)

Buat database `laravel`, lalu sesuaikan `.env`:

```sql
CREATE DATABASE laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=your_password
```

Pastikan ekstensi PHP `pdo_mysql` aktif.

### Database (SQLite)

```env
DB_CONNECTION=sqlite
# DB_DATABASE=database/database.sqlite
```

Buat file database:

```bash
# Linux/macOS
touch database/database.sqlite

# Windows PowerShell
New-Item -ItemType File -Path database/database.sqlite -Force
```

### Migrate & Seed

```bash
php artisan migrate
php artisan db:seed
```

Perintah artisan yang digunakan saat development:

```bash
php artisan make:model Courier -m
php artisan migrate
php artisan migrate:rollback
php artisan migrate:fresh --seed
```

## Running Tests

```bash
php artisan test
php artisan test --filter=CourierApiTest
```

Tests menggunakan SQLite in-memory (`phpunit.xml`).

## Development Server

```bash
php artisan serve
```

Base URL: `http://localhost:8000`

## Postman Collection

Import file [`postman/Laravel Courier API.postman_collection.json`](postman/Laravel%20Courier%20API.postman_collection.json) ke Postman:

1. Buka Postman → **Import** → pilih file collection di folder `postman/`
2. Pastikan variable `baseUrl` = `http://localhost:8000`
3. Jalankan request **Create Courier** terlebih dahulu; ID kurir otomatis disimpan ke variable `courierId`

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/couriers` | List kurir (paginated) |
| POST | `/api/couriers` | Tambah kurir |
| GET | `/api/couriers/{id}` | Detail kurir |
| PUT/PATCH | `/api/couriers/{id}` | Update kurir |
| DELETE | `/api/couriers/{id}` | Hapus kurir |

### Index query parameters

| Parameter | Example | Description |
|-----------|---------|-------------|
| `per_page` | `10` | Jumlah item per halaman (default: 15, max: 100) |
| `sort` | `registered_at` | `name` (default) atau `registered_at` (`created_at`) |
| `direction` | `desc` | `asc` (default) atau `desc` |
| `search` | `budi+agung` | Multi-token search pada nama (case-insensitive) |
| `level` | `2,3` | Filter level kurir (1–5) |

### Example requests

```bash
# List dengan pagination & sort default (nama)
curl "http://localhost:8000/api/couriers"

# Sort by tanggal didaftarkan
curl "http://localhost:8000/api/couriers?sort=registered_at&direction=desc"

# Search
curl "http://localhost:8000/api/couriers?search=budi+agung"

# Filter level
curl "http://localhost:8000/api/couriers?level=2,3"

# Create
curl -X POST "http://localhost:8000/api/couriers" \
  -H "Content-Type: application/json" \
  -d '{"name":"Budi Santoso","phone":"081234567890","email":"budi@example.com","level":3}'

# Show
curl "http://localhost:8000/api/couriers/1"

# Update
curl -X PUT "http://localhost:8000/api/couriers/1" \
  -H "Content-Type: application/json" \
  -d '{"name":"Budi Updated","level":4}'

# Delete
curl -X DELETE "http://localhost:8000/api/couriers/1"
```

## Courier fields

| Field | Type | Notes |
|-------|------|-------|
| `name` | string | Required |
| `phone` | string | Required, max 20 |
| `email` | string | Optional, unique |
| `level` | integer | Required, 1–5 |
| `is_active` | boolean | Default: true |
| `notes` | text | Optional |

## License

MIT
