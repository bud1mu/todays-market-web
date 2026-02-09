# Today's Market API Documentation

Dokumentasi ini menjelaskan cara Mobile Developer mengakses API **Today's Market** untuk kalender ekonomi, detail event, dan ringkasan AI. Semua contoh ditulis agar mudah diintegrasikan ke aplikasi Android (Kotlin).

---

## 1) Base URL
```
http://localhost/uas_sop/api/v1
```

> Jika backend dipasang di server produksi, ganti `localhost` dan base path sesuai domain Anda.

---

## 2) Authentication (API Key)
Semua endpoint data **wajib** memakai API Key.

Gunakan salah satu header berikut:
```
X-API-KEY: <API_KEY>
```
atau
```
Authorization: Bearer <API_KEY>
```

Jika API Key tidak valid atau tidak dikirim, server akan mengembalikan `401 Unauthorized`.

---

## 3) Error Codes
| HTTP Code | Makna | Contoh Pesan |
|-----------|------|--------------|
| 200 | Success | `status: "success"` |
| 400 | Bad Request | Input/format parameter tidak valid |
| 401 | Unauthorized | API Key salah / tidak dikirim |
| 404 | Not Found | Data tidak ditemukan |
| 500 | Server Error | Kesalahan internal server |

Contoh error response:
```json
{
  "status": "error",
  "message": "Invalid date format. Use YYYY-MM-DD."
}
```

---

## 4) Rincian Endpoint

### 4.0 GET /
**Kegunaan:** Menampilkan daftar endpoint yang tersedia (format JSON).  
**Auth:** Tidak perlu

**Contoh Request**
```
GET /api/v1
```

**Contoh Response (JSON)**
```json
{
  "status": "success",
  "base_url": "http://localhost/uas_sop/api/v1",
  "docs": "http://localhost/uas_sop/api/v1/docs",
  "endpoints": {
    "calendar": "/calendar",
    "detail": "/detail",
    "options": "/options",
    "summary": "/summary"
  }
}
```

---

### 4.0 GET /docs
**Kegunaan:** Dokumentasi HTML singkat (bukan JSON).  
**Auth:** Tidak perlu

**Contoh Request**
```
GET /api/v1/docs
```

### 4.1 GET /calendar
**Kegunaan:** Ambil data kalender ekonomi harian atau mingguan.  
**Auth:** API Key (wajib)

**Header**
| Key | Value |
|-----|-------|
| X-API-KEY | `<API_KEY>` |

**Query Params**
| Parameter | Tipe | Wajib | Deskripsi |
|-----------|------|-------|-----------|
| date | string (YYYY-MM-DD) | Tidak | Default hari ini |
| period | string | Tidak | `daily` / `week` (default: daily) |
| country | string | Tidak | Kode negara ISO, bisa multiple: `US,ID,JP` |
| category | string | Tidak | Filter kategori event |
| importance | string | Tidak | `high`, `medium`, `low` |

**Catatan**
- `period=week` memakai parameter `date` sebagai anchor minggu (Senin–Minggu).
- Field waktu dikirim sebagai `time_wib` (WIB).

**Contoh Request**
```
GET /api/v1/calendar?date=2026-01-30&period=week&country=US,ID
```

**Contoh Response (JSON)**
```json
{
  "status": "success",
  "meta": {
    "period": "week",
    "start_date": "2026-01-27",
    "end_date": "2026-02-02",
    "count": 12
  },
  "data": [
    {
      "occurrence_id": 123,
      "time_wib": "2026-01-30 08:30:00",
      "actual": "2.4",
      "forecast": "2.6",
      "previous": "2.5",
      "unit": "%",
      "event_id": 1694,
      "long_name": "Pidato Presiden AS Donald Trump",
      "event_cycle_suffix": "YoY",
      "currency": "USD",
      "importance": "high",
      "category": "central_banks",
      "country_name": "Amerika Serikat",
      "iso_code": "US"
    }
  ]
}
```

---

### 4.2 GET /detail
**Kegunaan:** Ambil detail 1 event occurrence + history event terkait.  
**Auth:** API Key (wajib)

**Header**
| Key | Value |
|-----|-------|
| X-API-KEY | `<API_KEY>` |

**Query Params**
| Parameter | Tipe | Wajib | Deskripsi |
|-----------|------|-------|-----------|
| id | integer | Ya | `occurrence_id` (bukan event_id) |

**Contoh Request**
```
GET /api/v1/detail?id=123
```

**Contoh Response (JSON)**
```json
{
  "status": "success",
  "data": {
    "info": {
      "occurrence_id": 123,
      "event_id": 1694,
      "event_name": "Pidato Presiden AS Donald Trump",
      "time_wib": "2026-01-30 08:30:00",
      "actual": "2.4",
      "forecast": "2.6",
      "previous": "2.5",
      "sentiment": "positive",
      "importance": "high",
      "currency": "USD",
      "country_name": "Amerika Serikat"
    },
    "history": [
      {
        "time_wib": "2025-12-30 08:30:00",
        "actual": "2.1",
        "forecast": "2.2",
        "previous": "2.0"
      }
    ]
  }
}
```

---

### 4.3 GET /options
**Kegunaan:** Ambil daftar filter (negara, kategori, volatilitas).  
**Auth:** API Key (wajib)

**Header**
| Key | Value |
|-----|-------|
| X-API-KEY | `<API_KEY>` |

**Contoh Request**
```
GET /api/v1/options
```

**Contoh Response (JSON)**
```json
{
  "status": "success",
  "data": {
    "countries": [
      { "iso_code": "US", "name": "Amerika Serikat" }
    ],
    "categories": [
      { "value": "inflation", "label": "Inflasi" }
    ],
    "volatility": [
      { "value": "high", "label": "High (Tinggi)" }
    ]
  }
}
```

---

### 4.4 GET /summary
**Kegunaan:** Ambil ringkasan AI pada tanggal tertentu.  
**Auth:** API Key (wajib)

**Header**
| Key | Value |
|-----|-------|
| X-API-KEY | `<API_KEY>` |

**Query Params**
| Parameter | Tipe | Wajib | Deskripsi |
|-----------|------|-------|-----------|
| date | string (YYYY-MM-DD) | Tidak | Default hari ini |

**Contoh Request**
```
GET /api/v1/summary?date=2026-01-30
```

**Contoh Response (JSON)**
```json
{
  "status": "success",
  "data": {
    "summary_date": "2026-01-30",
    "summary_text": "Ringkasan pasar...",
    "generated_at": "2026-01-30 15:00:00",
    "model_used": "gemini-pro"
  }
}
```

**Jika data tidak ada**
```json
{
  "status": "error",
  "message": "Summary not found for the given date."
}
```

---

## 5) Catatan Integrasi Mobile
- Pastikan semua request data menyertakan header `X-API-KEY`.
- Gunakan HTTPS di production.
- Untuk performa, gunakan caching di sisi mobile sesuai kebutuhan.
