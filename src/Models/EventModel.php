<?php
// src/Models/EventModel.php

class EventModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // --- FUNGSI HALAMAN DEPAN (INDEX) ---
    // src/Models/EventModel.php

    // src/Models/EventModel.php

    // Ubah nama parameter agar lebih fleksibel
    public function getDailyEvents($startDate, $filters = [], $endDate = null) {
        $sql = "
            SELECT 
                eo.occurrence_id,
                eo.occurrence_time,
                DATE_ADD(eo.occurrence_time, INTERVAL 7 HOUR) as time_wib,
                eo.actual, eo.forecast, eo.previous, eo.unit, eo.actual_to_forecast,
                
                ee.event_id,
                ee.long_name, ee.event_cycle_suffix, ee.currency, ee.importance, ee.category,
                
                c.name as country_name, c.iso_code, c.flag_slug
            FROM event_occurrences eo
            JOIN economic_events ee ON eo.event_id = ee.event_id
            JOIN countries c ON ee.country_id = c.country_id
            WHERE 1=1 
        ";

        $params = [];

        // --- LOGIKA TANGGAL (SINGLE DAY vs RANGE) ---
        if ($endDate) {
            // Jika ada End Date, gunakan RANGE (Mingguan)
            $sql .= " AND DATE(DATE_ADD(eo.occurrence_time, INTERVAL 7 HOUR)) BETWEEN :start_date AND :end_date";
            $params['start_date'] = $startDate;
            $params['end_date'] = $endDate;
        } else {
            // Jika tidak ada, gunakan Single Day
            $sql .= " AND DATE(DATE_ADD(eo.occurrence_time, INTERVAL 7 HOUR)) = :start_date";
            $params['start_date'] = $startDate;
        }

        // --- FILTER FILTER LAINNYA ---
        if (!empty($filters['country'])) {
            $countries = is_array($filters['country']) ? $filters['country'] : explode(',', $filters['country']);
            $countries = array_filter($countries);
            if (!empty($countries)) {
                $placeholders = [];
                foreach ($countries as $key => $code) {
                    $ph = ":country_$key";
                    $placeholders[] = $ph;
                    $params[$ph] = $code;
                }
                $sql .= " AND c.iso_code IN (" . implode(',', $placeholders) . ")";
            }
        }

        if (!empty($filters['category'])) {
            $sql .= " AND ee.category = :category";
            $params['category'] = $filters['category'];
        }

        if (!empty($filters['importance'])) {
            $sql .= " AND ee.importance = :importance";
            $params['importance'] = $filters['importance'];
        }

        // Urutkan berdasarkan Waktu
        $sql .= " ORDER BY eo.occurrence_time ASC, ee.importance DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }

    // --- HELPER UNTUK DROPDOWN FILTER ---

    // Ambil daftar negara yang tersedia di DB
    public function getFilterCountries() {
        $sql = "SELECT DISTINCT iso_code, name FROM countries ORDER BY name ASC";
        return $this->pdo->query($sql)->fetchAll();
    }

    // Ambil daftar kategori event
    public function getFilterCategories() {
        $sql = "SELECT DISTINCT category FROM economic_events WHERE category IS NOT NULL ORDER BY category ASC";
        return $this->pdo->query($sql)->fetchAll();
    }

    // --- FUNGSI HALAMAN DETAIL --
    // 1. Ambil Detail Satu Data (VERSI BERSIH & OPTIMIZED)
    public function getOccurrenceDetail($occurrenceId) {
        $sql = "
            SELECT 
                -- 1. Identitas Utama
                eo.occurrence_id,
                ee.event_id, -- Tetap diambil untuk keperluan fetch history, tapi hanya muncul sekali
                ee.long_name as event_name, -- Alias agar lebih jelas di JSON
                ee.event_cycle_suffix,
                
                -- 2. Waktu (Fokus ke WIB saja sesuai request)
                DATE_ADD(eo.occurrence_time, INTERVAL 7 HOUR) as time_wib,
                
                -- 3. Data Angka
                eo.actual, 
                eo.forecast, 
                eo.previous, 
                eo.unit, 
                eo.actual_to_forecast as sentiment, -- positive/negative/neutral
                
                -- 4. Meta Data Event
                ee.importance, 
                ee.currency, 
                ee.description, 
                ee.source_name, 
                ee.source_url,
                
                -- 5. Data Negara
                c.name as country_name, 
                c.iso_code, 
                c.flag_slug
                
            FROM event_occurrences eo
            JOIN economic_events ee ON eo.event_id = ee.event_id
            JOIN countries c ON ee.country_id = c.country_id
            WHERE eo.occurrence_id = :id
            LIMIT 1
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $occurrenceId]);
        return $stmt->fetch();
    }

    // 2. Ambil Riwayat (History) Event Tersebut (Berdasarkan Event ID Induk)
    public function getEventHistory($eventId, $limit = 10) {
        $sql = "
            SELECT 
                eo.occurrence_time,
                DATE_ADD(eo.occurrence_time, INTERVAL 7 HOUR) as time_wib,
                eo.actual, eo.forecast, eo.previous, eo.unit, eo.actual_to_forecast
            FROM event_occurrences eo
            WHERE eo.event_id = :eid
            ORDER BY eo.occurrence_time DESC 
            LIMIT :limit
        ";
        $stmt = $this->pdo->prepare($sql);
        // Pastikan parameter dibaca sebagai Integer agar aman
        $stmt->bindValue(':eid', $eventId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Ambil AI summary berdasarkan tanggal (YYYY-MM-DD)
    public function getAiSummaryByDate($date) {
        $sql = "SELECT summary_date, summary_text, generated_at, model_used
                FROM market_summaries
                WHERE summary_date = :summary_date
                ORDER BY generated_at DESC LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['summary_date' => $date]);
        return $stmt->fetch();
    }

    // Fallback untuk pemanggilan lama: tetap gunakan summary hari ini
    public function getLatestAiSummary() {
        return $this->getAiSummaryByDate(date('Y-m-d'));
    }
}
?>
