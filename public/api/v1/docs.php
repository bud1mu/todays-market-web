<?php
// public/api/v1/docs.php
header("Content-Type: text/html; charset=UTF-8");
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$baseUrl = $scheme . '://' . $host . $basePath;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Docs - Today's Market</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f7fb; color: #0f172a; }
        .wrap { max-width: 900px; margin: 24px auto; padding: 24px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; }
        h1 { margin-top: 0; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 6px; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0 24px; }
        th, td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; font-size: 14px; }
        th { background: #f8fafc; }
        .muted { color: #64748b; }
        .chip { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; background: #e2e8f0; }
    </style>
</head>
<body>
    <div class="wrap">
        <h1>API Docs - Today's Market</h1>
        <p class="muted">Base URL: <code><?php echo htmlspecialchars($baseUrl); ?></code></p>

        <h2>Authentication</h2>
        <p>Untuk endpoint data, sertakan salah satu header berikut:</p>
        <ul>
            <li><code>X-API-KEY: &lt;API_KEY&gt;</code></li>
            <li><code>Authorization: Bearer &lt;API_KEY&gt;</code></li>
        </ul>

        <h2>Error Codes</h2>
        <table>
            <thead>
                <tr>
                    <th>HTTP Code</th>
                    <th>Makna</th>
                    <th>Contoh Pesan</th>
                </tr>
            </thead>
            <tbody>
                <tr><td>200</td><td>Success</td><td><code>status: "success"</code></td></tr>
                <tr><td>400</td><td>Bad Request</td><td>Format parameter tidak valid</td></tr>
                <tr><td>401</td><td>Unauthorized</td><td>API Key salah / tidak dikirim</td></tr>
                <tr><td>404</td><td>Not Found</td><td>Data tidak ditemukan</td></tr>
                <tr><td>500</td><td>Server Error</td><td>Kesalahan internal server</td></tr>
            </tbody>
        </table>

        <h2>Endpoints</h2>
        <table>
            <thead>
                <tr>
                    <th>Method</th>
                    <th>Path</th>
                    <th>Auth</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="chip">GET</span></td>
                    <td><code>/calendar</code></td>
                    <td>API Key</td>
                    <td>Data kalender ekonomi</td>
                </tr>
                <tr>
                    <td><span class="chip">GET</span></td>
                    <td><code>/detail?id={occurrence_id}</code></td>
                    <td>API Key</td>
                    <td>Detail event</td>
                </tr>
                <tr>
                    <td><span class="chip">GET</span></td>
                    <td><code>/options</code></td>
                    <td>API Key</td>
                    <td>Opsi filter</td>
                </tr>
                <tr>
                    <td><span class="chip">GET</span></td>
                    <td><code>/summary?date=YYYY-MM-DD</code></td>
                    <td>API Key</td>
                    <td>Ringkasan AI</td>
                </tr>
            </tbody>
        </table>

        <h2>Detail Endpoint</h2>

        <h3>GET /calendar</h3>
        <p class="muted">Ambil data kalender ekonomi harian atau mingguan.</p>
        <table>
            <thead>
                <tr>
                    <th>Parameter</th>
                    <th>Tipe</th>
                    <th>Wajib</th>
                    <th>Deskripsi</th>
                </tr>
            </thead>
            <tbody>
                <tr><td>date</td><td>string (YYYY-MM-DD)</td><td>Tidak</td><td>Default hari ini</td></tr>
                <tr><td>period</td><td>string</td><td>Tidak</td><td><code>daily</code> / <code>week</code></td></tr>
                <tr><td>country</td><td>string</td><td>Tidak</td><td>ISO code, bisa multiple: <code>US,ID,JP</code></td></tr>
                <tr><td>category</td><td>string</td><td>Tidak</td><td>Filter kategori event</td></tr>
                <tr><td>importance</td><td>string</td><td>Tidak</td><td><code>high</code>, <code>medium</code>, <code>low</code></td></tr>
            </tbody>
        </table>
        <pre><code>curl -H "X-API-KEY: API_KEY_KAMU" \
"<?php echo htmlspecialchars($baseUrl); ?>/calendar?date=2026-01-27&period=week&country=US,ID"</code></pre>
        <pre><code>{
  "status": "success",
  "meta": { "period": "week", "start_date": "2026-01-27", "end_date": "2026-02-02", "count": 12 },
  "data": [ { "occurrence_id": 123, "time_wib": "2026-01-30 08:30:00", "long_name": "Pidato Presiden AS Donald Trump" } ]
}</code></pre>

        <h3>GET /detail</h3>
        <p class="muted">Ambil detail 1 occurrence + riwayat event.</p>
        <table>
            <thead>
                <tr><th>Parameter</th><th>Tipe</th><th>Wajib</th><th>Deskripsi</th></tr>
            </thead>
            <tbody>
                <tr><td>id</td><td>integer</td><td>Ya</td><td><code>occurrence_id</code></td></tr>
            </tbody>
        </table>
        <pre><code>curl -H "X-API-KEY: API_KEY_KAMU" \
"<?php echo htmlspecialchars($baseUrl); ?>/detail?id=123"</code></pre>
        <pre><code>{
  "status": "success",
  "data": {
    "info": { "occurrence_id": 123, "event_name": "Pidato Presiden AS Donald Trump", "time_wib": "2026-01-30 08:30:00" },
    "history": [ { "time_wib": "2025-12-30 08:30:00", "actual": "2.1" } ]
  }
}</code></pre>

        <h3>GET /options</h3>
        <p class="muted">Ambil opsi filter (negara, kategori, volatilitas).</p>
        <pre><code>curl -H "X-API-KEY: API_KEY_KAMU" \
"<?php echo htmlspecialchars($baseUrl); ?>/options"</code></pre>
        <pre><code>{
  "status": "success",
  "data": {
    "countries": [ { "iso_code": "US", "name": "Amerika Serikat" } ],
    "categories": [ { "value": "inflation", "label": "Inflasi" } ],
    "volatility": [ { "value": "high", "label": "High (Tinggi)" } ]
  }
}</code></pre>

        <h3>GET /summary</h3>
        <p class="muted">Ambil ringkasan AI pada tanggal tertentu.</p>
        <table>
            <thead>
                <tr><th>Parameter</th><th>Tipe</th><th>Wajib</th><th>Deskripsi</th></tr>
            </thead>
            <tbody>
                <tr><td>date</td><td>string (YYYY-MM-DD)</td><td>Tidak</td><td>Default hari ini</td></tr>
            </tbody>
        </table>
        <pre><code>curl -H "X-API-KEY: API_KEY_KAMU" \
"<?php echo htmlspecialchars($baseUrl); ?>/summary?date=2026-01-30"</code></pre>
        <pre><code>{
  "status": "success",
  "data": { "summary_date": "2026-01-30", "summary_text": "Ringkasan pasar...", "generated_at": "2026-01-30 15:00:00", "model_used": "gemini-pro" }
}</code></pre>

        <p class="muted">Tip: Akses <code><?php echo htmlspecialchars($baseUrl); ?>/</code> untuk daftar endpoint dalam format JSON.</p>
    </div>
</body>
</html>
