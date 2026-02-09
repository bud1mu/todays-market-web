# Today's Market

Aplikasi web + API untuk menampilkan kalender ekonomi, detail event, ringkasan AI pasar, dan panel admin monitoring API.

## Struktur Folder

- `config/`: konfigurasi aplikasi (`env.php`, `database.php`).
- `database/`: schema SQL (`schema.sql`).
- `public/`: web root (halaman user/admin dan endpoint API).
- `public/api/v1/`: endpoint API v1 + bootstrap API.
- `scripts/`: script automation/AI analyst.
- `src/Models/`: query/model database.
- `src/Support/`: helper reusable (auth web, auth API, HTTP response).

## Prasyarat

- PHP 8.1+
- MySQL 8+

## Setup Lokal

1. Copy contoh environment:
```bash
cp .env.example .env
```

2. Isi nilai environment penting di `.env`:
- `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`

3. Import schema database:
```bash
mysql -u <user> -p <db_name> < database/schema.sql
```

4. Jalankan aplikasi via web server (DocumentRoot ke folder `public` atau pakai rewrite di root).


