<?php
// File: public/index.php

require_once '../config/database.php';
require_once '../src/Models/EventModel.php';
require_once './_auth_web.php';

requireLogin();

// --- KAMUS TERJEMAHAN KATEGORI ---
$catTrans = [
    'employment' => 'Ketenagakerjaan',
    'inflation' => 'Inflasi',
    'central_banks' => 'Bank Sentral',
    'central_bank' => 'Bank Sentral',
    'bonds' => 'Obligasi',
    'economic_activity' => 'Aktivitas Ekonomi',
    'confidence_index' => 'Indeks Kepercayaan',
    'balance' => 'Neraca Pembayaran',
    'balance_of_payments' => 'Neraca Pembayaran',
    'credit' => 'Kredit',
    'housing' => 'Perumahan',
    'prices' => 'Harga-harga',
    'government' => 'Pemerintah',
    'business' => 'Bisnis',
    'consumer' => 'Konsumen',
    'gdp' => 'PDB (GDP)',
    'labor_market' => 'Pasar Tenaga Kerja',
    'trade' => 'Perdagangan',
    'taxes' => 'Pajak',
    'commodities' => 'Komoditas',
    'currencies' => 'Mata Uang'
];

function translateCategory($englishCat) {
    global $catTrans;
    $key = strtolower($englishCat);
    return $catTrans[$key] ?? ucwords(str_replace('_', ' ', $englishCat)); 
}

// --- INIT MODEL ---
$eventModel = new EventModel($pdo);

// --- LOGIC TANGGAL & MINGGUAN ---
$realToday = date('Y-m-d');
$viewMode = $_GET['period'] ?? 'daily';

if ($viewMode === 'week') {
    $ts = strtotime('monday this week');
    $startDate = date('Y-m-d', $ts);
    $endDate   = date('Y-m-d', strtotime('sunday this week', $ts));
    $currentDate = $realToday;
} else {
    $currentDate = $_GET['date'] ?? $realToday;
    $startDate = $currentDate;
    $endDate = null;
}

// --- AMBIL AI SUMMARY SESUAI TANGGAL DI URL ---
$aiSummaryDateParam = $_GET['summary_date'] ?? null;
$aiSummaryDate = $aiSummaryDateParam ?: $currentDate;
$aiSummary = $eventModel->getAiSummaryByDate($aiSummaryDate);
$aiSummaryModel = 'GEMINI AI';
if (is_array($aiSummary) && !empty($aiSummary['model_used'])) {
    $aiSummaryModel = $aiSummary['model_used'];
}
$aiSummaryDate = null;
if (is_array($aiSummary) && !empty($aiSummary['summary_date'])) {
    $aiSummaryDate = $aiSummary['summary_date'];
}

$weekSummaries = [];
if ($viewMode === 'week') {
    $stmt = $pdo->prepare("
        SELECT summary_date, summary_text, generated_at, model_used
        FROM market_summaries
        WHERE summary_date BETWEEN :start AND :end
        ORDER BY generated_at DESC
    ");
    $stmt->execute([
        'start' => $startDate,
        'end' => $endDate
    ]);
    $rows = $stmt->fetchAll();
    foreach ($rows as $r) {
        $d = $r['summary_date'];
        if (!isset($weekSummaries[$d])) {
            $weekSummaries[$d] = $r;
        }
    }
}

$fixedYesterday = date('Y-m-d', strtotime($realToday . ' -1 day'));
$fixedTomorrow  = date('Y-m-d', strtotime($realToday . ' +1 day'));

// --- LOGIC FILTER ---
$filterCountries = $_GET['country'] ?? []; 
if (is_string($filterCountries)) $filterCountries = explode(',', $filterCountries);
$filterCategory = $_GET['category'] ?? '';
$filterImportance = $_GET['importance'] ?? '';

$filters = [
    'country' => $filterCountries,
    'category' => $filterCategory,
    'importance' => $filterImportance
];

$optCountries = $eventModel->getFilterCountries();
$optCategories = $eventModel->getFilterCategories();

// --- AMBIL DATA UTAMA ---
$events = $eventModel->getDailyEvents($startDate, $filters, $endDate);

// --- HELPER FUNCTIONS ---
function getLink($params = []) {
    $query = array_merge($_GET, $params);
    if (isset($params['date'])) unset($query['period']);
    return "?" . http_build_query($query);
}

function formatIndoDate($dateStr) {
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ts = strtotime($dateStr);
    return $days[date('w', $ts)] . ", " . date('j', $ts) . " " . $months[date('n', $ts)] . " " . date('Y', $ts);
}

function renderStars($importance) {
    $ac = ($importance == 'medium') ? 2 : (($importance == 'high') ? 3 : 1);
    $h = '<div class="flex gap-0.5">'; for($i=1;$i<=3;$i++) {
        $color = ($i <= $ac) ? 'text-gray-800' : 'text-gray-300';
        $h .= '<svg class="w-3.5 h-3.5 '.$color.' fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
    }
    return $h . '</div>';
}
function formatVal($val, $unit) {
    if ($val === null) return '';
    return '<span class="tabular-nums">' . (float)$val . '</span><span class="text-xs ml-0.5 text-gray-500 font-normal">' . $unit . '</span>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalender Ekonomi - Today's Market</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/theme.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: 'Space Grotesk', sans-serif; }
        .dropdown-scroll::-webkit-scrollbar { width: 6px; }
        .dropdown-scroll::-webkit-scrollbar-track { background: #f1f1f1; }
        .dropdown-scroll::-webkit-scrollbar-thumb { background: #ccc; border-radius: 3px; }
    </style>
</head>
<body class="min-h-screen loading">

    <nav class="nav-glass border-b border-gray-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative flex items-center justify-center sm:justify-between sm:h-16 gap-3 py-2 sm:py-0 w-full">
                <button id="mobileMenuBtn" class="sm:hidden absolute left-0 inline-flex items-center justify-center w-10 h-10 rounded-full border border-gray-200 text-gray-700 hover:text-blue-700 hover:border-blue-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <div class="flex items-center gap-3 mx-auto sm:mx-0">
                    <div class="bg-blue-600 text-white p-1.5 rounded">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    </div>
                    <span class="text-2xl font-bold text-gray-800 tracking-tight">Today's Market</span>
                </div>
                <div class="hidden sm:flex items-center gap-3 flex-wrap justify-start sm:justify-end">
                    <a href="beranda" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">Beranda</a>
                    <a href="api_key" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">API Key</a>
                    <a href="pengaturan" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">Pengaturan</a>
                    <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="admin/" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">Admin</a>
                    <?php endif; ?>
                    <a href="logout" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">Keluar</a>
                </div>
            </div>
        </div>
    </nav>


    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 fade-up">
        <div class="flex flex-col lg:flex-row gap-6">
            <div class="w-full lg:w-3/4 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Kalender Ekonomi</h1>
                    <button id="aiSidebarBtn" class="lg:hidden inline-flex items-center gap-2 text-xs font-semibold text-blue-700 border border-blue-200 bg-white rounded-full px-3 py-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        Lihat Analisa AI
                    </button>
                </div>

                <div class="surface">
                    <div class="p-4 border-b border-gray-200 bg-gray-50 rounded-t-lg">
                        <div class="flex flex-nowrap gap-2 bg-gray-200 p-1 rounded-lg overflow-x-auto whitespace-nowrap max-w-full">
                            <a href="<?php echo getLink(['date' => $fixedYesterday]); ?>" class="px-4 py-1.5 text-sm font-medium rounded-md transition <?php echo ($viewMode == 'daily' && $currentDate == $fixedYesterday) ? 'bg-white text-blue-700 shadow-sm' : 'text-gray-600 hover:bg-white hover:shadow-sm'; ?>">Kemarin</a>
                            <a href="<?php echo getLink(['date' => $realToday]); ?>" class="px-4 py-1.5 text-sm font-medium rounded-md transition <?php echo ($viewMode == 'daily' && $currentDate == $realToday) ? 'bg-white text-blue-700 shadow-sm' : 'text-gray-600 hover:bg-white hover:shadow-sm'; ?>">Hari Ini</a>
                            <a href="<?php echo getLink(['date' => $fixedTomorrow]); ?>" class="px-4 py-1.5 text-sm font-medium rounded-md transition <?php echo ($viewMode == 'daily' && $currentDate == $fixedTomorrow) ? 'bg-white text-blue-700 shadow-sm' : 'text-gray-600 hover:bg-white hover:shadow-sm'; ?>">Besok</a>
                            <a href="<?php echo getLink(['period' => 'week']); ?>" class="px-4 py-1.5 text-sm font-medium rounded-md transition <?php echo ($viewMode == 'week') ? 'bg-white text-blue-700 shadow-sm' : 'text-gray-600 hover:bg-white hover:shadow-sm'; ?>">Minggu Ini</a>
                        <form action="" method="GET" class="flex items-center">
                            <input type="date" name="date" value="<?php echo $currentDate; ?>" onchange="this.form.submit()" class="border border-gray-300 bg-white text-gray-700 text-sm rounded-md px-3 py-1.5 focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer shrink-0">
                            <?php foreach($filterCountries as $fc): ?>
                                <input type="hidden" name="country[]" value="<?php echo $fc; ?>">
                            <?php endforeach; ?>
                            <input type="hidden" name="category" value="<?php echo $filterCategory; ?>">
                            <input type="hidden" name="importance" value="<?php echo $filterImportance; ?>">
                        </form>
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-gray-50 border-b border-gray-200">
                        <div class="flex items-center gap-4">
                            <div class="flex items-end gap-2">
                                <div class="text-2xl sm:text-3xl font-bold text-gray-900 tabular-nums leading-none" id="nowHour">--</div>
                                <div class="flex flex-col leading-none pb-0.5">
                                    <span class="text-[10px] uppercase tracking-wider text-gray-500">WIB</span>
                                </div>
                            </div>
                            <div class="w-px h-8 bg-gray-200 shrink-0" aria-hidden="true"></div>
                            <div class="text-center text-[11px] sm:text-xl text-gray-600 flex-1 leading-tight">
                                <div class="font-semibold text-gray-800 sm:hidden" id="nowDay">-</div>
                                <div class="text-gray-600 sm:hidden" id="nowDate">-</div>
                                <div class="hidden sm:block font-semibold text-gray-800">
                                    <span id="nowDayDesktop">-</span>,
                                    <span id="nowDateDesktop">-</span>
                                </div>
                            </div>
                            
                        </div>
                    </div>

                    <div class="sm:hidden px-4 pt-3 pb-2 bg-gray-50 border-b border-gray-200">
                        <button id="toggleFilters" type="button" class="w-full text-sm font-semibold text-blue-700 border border-blue-200 bg-white rounded-md px-3 py-2">
                            Tampilkan Filter
                        </button>
                    </div>
                    <form id="filterPanel" action="" method="GET" class="hidden sm:flex p-4 bg-gray-50 border-b border-gray-200 flex-wrap gap-4 items-end relative z-20">
                        <?php if($viewMode == 'week'): ?>
                            <input type="hidden" name="period" value="week">
                        <?php else: ?>
                            <input type="hidden" name="date" value="<?php echo $currentDate; ?>">
                        <?php endif; ?>

                        <div class="flex-1 min-w-0 sm:min-w-[250px]" 
                             x-data='{ 
                                open: false, 
                                search: "", 
                                selected: <?php echo json_encode($filterCountries); ?>,
                                allCountries: <?php echo json_encode($optCountries); ?>,
                                get filteredList() {
                                    if (this.search === "") return this.allCountries;
                                    return this.allCountries.filter(c => c.name.toLowerCase().includes(this.search.toLowerCase()));
                                },
                                toggle(code) {
                                    if (this.selected.includes(code)) {
                                        this.selected = this.selected.filter(c => c !== code);
                                    } else {
                                        this.selected.push(code);
                                    }
                                },
                                selectAll() { this.selected = this.filteredList.map(c => c.iso_code); },
                                clearAll() { this.selected = []; }
                             }'>
                             
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Negara</label>
                            <div class="relative" @click.outside="open = false">
                                <button type="button" @click="open = !open" 
                                        class="w-full bg-white border border-gray-300 text-gray-700 text-sm rounded-md px-3 py-2 text-left flex justify-between items-center focus:ring-2 focus:ring-blue-500 hover:bg-gray-50">
                                    <span class="truncate" x-text="selected.length > 0 ? selected.length + ' Negara Terpilih' : 'Cari negara...'"></span>
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </button>
                                <div x-show="open" x-transition.opacity.duration.200ms class="absolute top-full left-0 mt-1 w-[350px] sm:w-[500px] md:w-[600px] bg-white border border-gray-300 rounded-lg shadow-2xl z-50 flex flex-col" style="display: none;">
                                    <div class="p-3 border-b border-gray-100 bg-white rounded-t-lg sticky top-0 z-10">
                                        <input type="text" x-model="search" placeholder="Cari negara..." class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none mb-2">
                                        <div class="flex justify-between items-center text-xs">
                                            <div class="flex gap-3"><button type="button" @click="selectAll()" class="text-blue-600 hover:underline">Pilih Semua</button><button type="button" @click="clearAll()" class="text-red-500 hover:underline">Hapus Semua</button></div>
                                        </div>
                                        <div class="flex flex-wrap gap-2 mt-3 max-h-24 overflow-y-auto dropdown-scroll" x-show="selected.length > 0">
                                            <template x-for="code in selected" :key="code"><div class="flex items-center gap-1 bg-blue-50 border border-blue-200 text-blue-800 px-2 py-0.5 rounded text-xs"><span x-text="code"></span><button type="button" @click="toggle(code)" class="text-blue-500 ml-1">&times;</button></div></template>
                                        </div>
                                    </div>
                                    <div class="p-3 overflow-y-auto dropdown-scroll max-h-[300px] bg-gray-50/50">
                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                            <template x-for="c in filteredList" :key="c.iso_code"><label class="flex items-center gap-2 p-2 rounded cursor-pointer hover:bg-blue-50"><input type="checkbox" :value="c.iso_code" :checked="selected.includes(c.iso_code)" @change="toggle(c.iso_code)" class="rounded w-4 h-4"><img :src="'https://flagcdn.com/20x15/'+c.iso_code.toLowerCase()+'.png'" class="w-5 h-4"><span class="text-sm truncate" x-text="c.name"></span></label></template>
                                        </div>
                                    </div>
                                    <div class="p-3 border-t border-gray-100 bg-white rounded-b-lg flex justify-between items-center">
                                        <button type="button" @click="selected = <?php echo json_encode($filterCountries); ?>; open = false" class="text-gray-500 text-sm">Batal</button>
                                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-6 rounded shadow-sm">Terapkan Filter</button>
                                    </div>
                                </div>
                            </div>
                            <template x-for="code in selected" :key="code"><input type="hidden" name="country[]" :value="code"></template>
                        </div>

                        <div class="flex-1 min-w-0 sm:min-w-[150px]">
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Kategori</label>
                            <select name="category" onchange="this.form.submit()" class="w-full border border-gray-300 text-gray-700 text-sm rounded-md px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                                <option value="">Semua Kategori</option>
                                <?php foreach($optCategories as $cat): ?>
                                    <option value="<?php echo $cat['category']; ?>" <?php echo ($filterCategory == $cat['category']) ? 'selected' : ''; ?>><?php echo translateCategory($cat['category']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="flex-1 min-w-0 sm:min-w-[150px]">
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Volatilitas</label>
                            <select name="importance" onchange="this.form.submit()" class="w-full border border-gray-300 text-gray-700 text-sm rounded-md px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none bg-white">
                                <option value="">Semua Tingkat</option>
                                <option value="high" <?php echo ($filterImportance == 'high') ? 'selected' : ''; ?>>High (Tinggi)</option>
                                <option value="medium" <?php echo ($filterImportance == 'medium') ? 'selected' : ''; ?>>Medium (Sedang)</option>
                                <option value="low" <?php echo ($filterImportance == 'low') ? 'selected' : ''; ?>>Low (Rendah)</option>
                            </select>
                        </div>

                        <?php if(!empty($filterCountries) || $filterCategory || $filterImportance): ?>
                        <div><a href="<?php echo getLink(['country'=>[], 'category'=>'', 'importance'=>'']); ?>" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-red-600 bg-white hover:bg-red-50 transition h-[38px]">Reset</a></div>
                        <?php endif; ?>
                    </form>

                    <div class="loading-only px-5 py-6">
                        <div class="h-4 bg-gray-200 rounded w-1/3 mb-4 animate-pulse"></div>
                        <div class="space-y-3 animate-pulse">
                            <div class="h-10 bg-gray-200 rounded"></div>
                            <div class="h-10 bg-gray-200 rounded"></div>
                            <div class="h-10 bg-gray-200 rounded"></div>
                            <div class="h-10 bg-gray-200 rounded"></div>
                        </div>
                    </div>
                    <div class="hidden sm:block overflow-x-auto relative z-0 content-fade">
                        <table class="w-full text-left border-collapse min-w-[900px] text-xs sm:text-sm">
                            <?php if ($viewMode == 'daily'): ?>
                            <thead class="bg-white">
                                <tr class="border-b border-gray-200">
                                    <th colspan="7" class="py-4 px-5 text-lg font-bold text-gray-800 bg-white">
                                        <?php echo formatIndoDate($currentDate); ?>
                                    </th>
                                </tr>
                                <tr class="text-xs font-semibold text-gray-500 uppercase border-b border-gray-200 tracking-wider bg-gray-50">
                                    <th class="py-3 px-5 w-20">Waktu</th>
                                    <th class="py-3 px-2 w-16 text-center">Negara</th>
                                    <th class="py-3 px-2 text-center w-28">Volatilitas</th>
                                    <th class="py-3 px-2">Peristiwa</th>
                                    <th class="py-3 px-2 text-right w-24">Aktual</th>
                                    <th class="py-3 px-2 text-right w-24">Perkiraan</th>
                                    <th class="py-3 px-5 text-right w-24">Sebelum</th>
                                </tr>
                            </thead>
                            <?php endif; ?>
                            <?php if ($viewMode == 'week'): ?>
                            <thead class="bg-white">
                                <tr class="text-xs font-semibold text-gray-500 uppercase border-b border-gray-200 tracking-wider bg-gray-50">
                                    <th class="py-3 px-5 w-20">Waktu</th>
                                    <th class="py-3 px-2 w-16 text-center">Negara</th>
                                    <th class="py-3 px-2 text-center w-28">Volatilitas</th>
                                    <th class="py-3 px-2">Peristiwa</th>
                                    <th class="py-3 px-2 text-right w-24">Aktual</th>
                                    <th class="py-3 px-2 text-right w-24">Perkiraan</th>
                                    <th class="py-3 px-5 text-right w-24">Sebelum</th>
                                </tr>
                            </thead>
                            <?php endif; ?>
                            
                            <tbody class="text-sm divide-y divide-gray-100">
                                <?php if (empty($events)): ?>
                                    <tr>
                                        <td colspan="7" class="py-12 text-center text-gray-500">
                                            <div class="flex flex-col items-center justify-center">
                                                <svg class="w-10 h-10 text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                <span class="font-medium">Tidak ada data sesuai filter.</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php 
                                    $currentLoopDate = ''; 
                                    foreach ($events as $row): 
                                        $rowTimeWib = $row['time_wib'] ?? date('Y-m-d H:i:s', strtotime($row['occurrence_time']) + (7*3600));
                                        $rowDate = date('Y-m-d', strtotime($rowTimeWib));

                                        if ($viewMode == 'week' && $rowDate !== $currentLoopDate): 
                                            $currentLoopDate = $rowDate;
                                    ?>
                                        <tr class="bg-gray-100 border-t border-b border-gray-200">
                                            <th colspan="7" class="py-2 px-5 text-sm font-bold text-gray-700">
                                                <?php echo formatIndoDate($rowDate); ?>
                                            </th>
                                        </tr>
                                    <?php endif; ?>

                                    <tr class="hover:bg-blue-50 transition duration-150 group cursor-default bg-white">
                                        <td class="py-3 px-5 font-mono text-gray-600 whitespace-nowrap">
                                            <?php echo date('H:i', strtotime($rowTimeWib)); ?>
                                        </td>
                                        <td class="py-3 px-2 text-center">
                                            <div class="flex flex-col items-center justify-center">
                                                <img src="https://flagcdn.com/24x18/<?php echo strtolower($row['iso_code']); ?>.png" class="rounded shadow-sm" width="20">
                                                <span class="text-[10px] font-bold text-gray-500 mt-0.5"><?php echo $row['currency']; ?></span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-2 flex justify-center items-center h-full pt-4">
                                            <?php echo renderStars($row['importance']); ?>
                                        </td>
                                        <td class="py-3 px-2">
                                            <a href="detail/<?php echo $row['occurrence_id']; ?>" class="font-semibold text-gray-800 hover:text-blue-700 hover:underline transition decoration-blue-500 underline-offset-2 block">
                                                <?php echo $row['long_name']; ?>
                                                <?php if (!empty($row['event_cycle_suffix'])): ?>
                                                    (<?php echo $row['event_cycle_suffix']; ?>)
                                                <?php endif; ?>
                                            </a>
                                            <?php if(!empty($row['category'])): ?>
                                                <span class="text-[10px] text-gray-400 uppercase tracking-wide"><?php echo translateCategory($row['category']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-2 text-right font-bold tabular-nums whitespace-nowrap">
                                            <?php 
                                                $colorClass = 'text-gray-900'; 
                                                if ($row['actual'] !== null) {
                                                if ($row['actual_to_forecast'] == 'positive') $colorClass = 'text-green-600';
                                                if ($row['actual_to_forecast'] == 'negative') $colorClass = 'text-red-600';
                                            }
                                            ?>
                                            <span class="<?php echo $colorClass; ?> tabular-nums"><?php echo formatVal($row['actual'], $row['unit']); ?></span>
                                        </td>
                                        <td class="py-3 px-2 text-right text-gray-800 font-medium tabular-nums whitespace-nowrap"><?php echo formatVal($row['forecast'], $row['unit']); ?></td>
                                        <td class="py-3 px-5 text-right text-gray-500 tabular-nums whitespace-nowrap"><?php echo formatVal($row['previous'], $row['unit']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="sm:hidden content-fade">
                        <?php if ($viewMode == 'daily'): ?>
                            <div class="text-base font-semibold text-gray-700 px-4 pt-2"><?php echo formatIndoDate($currentDate); ?></div>
                        <?php endif; ?>

                        <?php if (empty($events)): ?>
                            <div class="py-6 text-center text-gray-500">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="w-10 h-10 text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span class="font-medium text-sm">Tidak ada data sesuai filter.</span>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php
                                $currentLoopDate = '';
                                foreach ($events as $row):
                                    $rowTimeWib = $row['time_wib'] ?? date('Y-m-d H:i:s', strtotime($row['occurrence_time']) + (7*3600));
                                    $rowDate = date('Y-m-d', strtotime($rowTimeWib));

                                    if ($viewMode == 'week' && $rowDate !== $currentLoopDate):
                                        $currentLoopDate = $rowDate;
                            ?>
                                <div class="pt-4 text-sm font-semibold text-gray-600 uppercase tracking-wide px-4"><?php echo formatIndoDate($rowDate); ?></div>
                            <?php endif; ?>

                            <div class="border-b border-gray-200 py-4 px-4">
                                <div class="flex items-start gap-3">
                                    <div class="min-w-[68px] text-sm font-mono text-gray-700">
                                        <?php echo date('H:i', strtotime($rowTimeWib)); ?>
                                        <div class="mt-2"><?php echo renderStars($row['importance']); ?></div>
                                    </div>
                                    <div class="flex flex-col flex-1 gap-1">
                                        <div class="flex items-center gap-2">
                                            <img src="https://flagcdn.com/24x18/<?php echo strtolower($row['iso_code']); ?>.png" class="rounded shadow-sm" width="20" alt="">
                                            <span class="text-[11px] font-semibold text-gray-500"><?php echo $row['currency']; ?></span>
                                        </div>
                                        <a href="detail/<?php echo $row['occurrence_id']; ?>" class="font-semibold text-gray-800 hover:text-blue-700 hover:underline transition decoration-blue-500 underline-offset-2 text-sm leading-snug">
                                            <?php echo $row['long_name']; ?>
                                            <?php if (!empty($row['event_cycle_suffix'])): ?>
                                                (<?php echo $row['event_cycle_suffix']; ?>)
                                            <?php endif; ?>
                                        </a>
                                        <div class="text-xs text-gray-600 flex flex-wrap gap-x-3 gap-y-1">
                                            <?php
                                                $colorClass = 'text-gray-900';
                                                if ($row['actual'] !== null) {
                                                    if ($row['actual_to_forecast'] == 'positive') $colorClass = 'text-green-600';
                                                    if ($row['actual_to_forecast'] == 'negative') $colorClass = 'text-red-600';
                                                }
                                            ?>
                                            <span>Aktual: <span class="font-semibold <?php echo $colorClass; ?>"><?php echo formatVal($row['actual'], $row['unit']); ?></span></span>
                                            <span>Prediksi: <span class="font-semibold text-gray-800"><?php echo formatVal($row['forecast'], $row['unit']); ?></span></span>
                                            <span>Sebelumnya: <span class="text-gray-500"><?php echo formatVal($row['previous'], $row['unit']); ?></span></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="hidden lg:block w-full lg:w-1/4 space-y-6">
                <div class="bg-white/80 backdrop-blur border border-indigo-100 rounded-2xl shadow-[0_12px_40px_-20px_rgba(79,70,229,0.6)] p-5 lg:sticky lg:top-24 h-auto lg:h-[70vh] max-h-none lg:max-h-[70vh] flex flex-col overflow-hidden">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="bg-gradient-to-br from-indigo-600 to-blue-500 text-white p-2 rounded-xl shadow-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            </div>
                            <div>
                                <h3 class="font-semibold text-indigo-950 text-sm">Budi AI</h3>
                                <div class="text-[10px] text-indigo-500 uppercase tracking-wider">Today's Market</div>
                            </div>
                        </div>
                        <span class="text-[10px] font-semibold bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-full border border-indigo-200 uppercase" data-role="ai-model">
                            <?php echo $aiSummaryModel; ?>
                        </span>
                    </div>
                    <div class="loading-only mt-4 space-y-3 animate-pulse">
                        <div class="h-2 bg-indigo-100 rounded w-3/4"></div>
                        <div class="h-2 bg-indigo-100 rounded w-full"></div>
                        <div class="h-2 bg-indigo-100 rounded w-5/6"></div>
                        <div class="h-2 bg-indigo-100 rounded w-2/3"></div>
                    </div>
                    <?php if ($viewMode == 'week'): ?>
                    <form action="" method="GET" class="mt-3">
                        <input type="hidden" name="period" value="week">
                        <input type="hidden" name="date" value="<?php echo $currentDate; ?>">
                        <?php foreach($filterCountries as $fc): ?>
                            <input type="hidden" name="country[]" value="<?php echo $fc; ?>">
                        <?php endforeach; ?>
                        <input type="hidden" name="category" value="<?php echo $filterCategory; ?>">
                        <input type="hidden" name="importance" value="<?php echo $filterImportance; ?>">
                        <label class="block text-xs font-semibold text-indigo-700 uppercase tracking-wide mb-1">Analisa  AI</label>
                        <select name="summary_date" class="ai-summary-select w-full border border-indigo-200 text-indigo-700 text-xs rounded-md px-2 py-1.5 bg-white focus:ring-2 focus:ring-indigo-400">
                            <?php for ($i=0; $i<7; $i++): ?>
                                <?php $d = date('Y-m-d', strtotime($startDate . " +$i day")); ?>
                                <option value="<?php echo $d; ?>" <?php echo ($aiSummaryDate === $d || $aiSummaryDateParam === $d) ? 'selected' : ''; ?>>
                                    <?php echo formatIndoDate($d); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </form>
                    <?php endif; ?>

                    <div class="mt-4 text-sm text-gray-700 leading-relaxed flex-1 overflow-y-auto pr-2 content-fade">
                        <?php $hasSummary = !empty($aiSummary['summary_text']); ?>
                        <div class="text-[11px] font-semibold text-indigo-700 uppercase tracking-wide mb-2 <?php echo $hasSummary ? '' : 'hidden'; ?>" data-role="ai-date">
                            <?php echo $aiSummaryDate ? formatIndoDate($aiSummaryDate) : ''; ?>
                        </div>
                        <div class="prose prose-sm prose-indigo max-w-none <?php echo $hasSummary ? '' : 'hidden'; ?>" data-role="ai-text">
                            <?php echo $hasSummary ? $aiSummary['summary_text'] : ''; ?>
                        </div>
                        <div class="text-xs text-indigo-500 text-center bg-indigo-50/60 border border-dashed border-indigo-200 rounded-lg p-3 <?php echo $hasSummary ? 'hidden' : ''; ?>" data-role="ai-empty">
                            Belum ada analisa AI untuk tanggal ini.
                        </div>
                        <div class="mt-4 pt-3 border-t border-indigo-100 text-[10px] text-gray-400 flex items-center justify-between">
                            <span class="text-indigo-500">Powered by Gemini AI</span>
                            <span data-role="ai-updated" class="<?php echo $hasSummary ? '' : 'hidden'; ?>">Diupdate: <?php echo $hasSummary ? date('H:i', strtotime($aiSummary['generated_at'])) . ' WIB' : ''; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="mobileMenu" class="mobile-overlay hidden">
        <div class="mobile-drawer">
            <div class="p-5 border-b border-gray-200 flex items-center justify-between">
                <span class="text-lg font-semibold text-gray-800">Menu</span>
                <button id="mobileMenuClose" class="w-9 h-9 rounded-full border border-gray-200 text-gray-600 hover:text-blue-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="p-5 flex flex-col gap-3 text-sm">
                <a href="beranda" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Beranda</a>
                <a href="api_key" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">API Key</a>
                <a href="pengaturan" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Pengaturan</a>
                <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin/" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Admin</a>
                <?php endif; ?>
                <a href="logout" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Keluar</a>
            </div>
        </div>
    </div>

    <div id="aiSidebar" class="mobile-overlay hidden lg:hidden">
        <div class="mobile-drawer flex flex-col">
            <div class="p-5 border-b border-gray-200 flex items-center justify-between">
                <span class="text-lg font-semibold text-gray-800">Analisa AI</span>
                <button id="aiSidebarClose" class="w-9 h-9 rounded-full border border-gray-200 text-gray-600 hover:text-blue-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="p-5 overflow-y-auto flex-1 drawer-scroll">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="bg-gradient-to-br from-indigo-600 to-blue-500 text-white p-2 rounded-xl shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-indigo-950 text-sm">Budi AI</h3>
                            <div class="text-[10px] text-indigo-500 uppercase tracking-wider">Today's Market</div>
                        </div>
                    </div>
                    <span class="text-[10px] font-semibold bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-full border border-indigo-200 uppercase" data-role="ai-model">
                        <?php echo $aiSummaryModel; ?>
                    </span>
                </div>
                <?php if ($viewMode == 'week'): ?>
                <form action="" method="GET" class="mt-3">
                    <input type="hidden" name="period" value="week">
                    <input type="hidden" name="date" value="<?php echo $currentDate; ?>">
                    <?php foreach($filterCountries as $fc): ?>
                        <input type="hidden" name="country[]" value="<?php echo $fc; ?>">
                    <?php endforeach; ?>
                    <input type="hidden" name="category" value="<?php echo $filterCategory; ?>">
                    <input type="hidden" name="importance" value="<?php echo $filterImportance; ?>">
                    <label class="block text-xs font-semibold text-indigo-700 uppercase tracking-wide mb-1">Analisa AI</label>
                    <select name="summary_date" class="ai-summary-select w-full border border-indigo-200 text-indigo-700 text-xs rounded-md px-2 py-1.5 bg-white focus:ring-2 focus:ring-indigo-400">
                        <?php for ($i=0; $i<7; $i++): ?>
                            <?php $d = date('Y-m-d', strtotime($startDate . " +$i day")); ?>
                            <option value="<?php echo $d; ?>" <?php echo ($aiSummaryDate === $d || $aiSummaryDateParam === $d) ? 'selected' : ''; ?>>
                                <?php echo formatIndoDate($d); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </form>
                <?php endif; ?>

                <div class="mt-4 text-sm text-gray-700 leading-relaxed">
                    <?php $hasSummary = !empty($aiSummary['summary_text']); ?>
                    <div class="text-[11px] font-semibold text-indigo-700 uppercase tracking-wide mb-2 <?php echo $hasSummary ? '' : 'hidden'; ?>" data-role="ai-date">
                        <?php echo $aiSummaryDate ? formatIndoDate($aiSummaryDate) : ''; ?>
                    </div>
                    <div class="prose prose-sm prose-indigo max-w-none <?php echo $hasSummary ? '' : 'hidden'; ?>" data-role="ai-text">
                        <?php echo $hasSummary ? $aiSummary['summary_text'] : ''; ?>
                    </div>
                    <div class="text-xs text-indigo-500 text-center bg-indigo-50/60 border border-dashed border-indigo-200 rounded-lg p-3 <?php echo $hasSummary ? 'hidden' : ''; ?>" data-role="ai-empty">
                        Belum ada analisa AI untuk tanggal ini.
                    </div>
                    <div class="mt-4 pt-3 border-t border-indigo-100 text-[10px] text-gray-400 flex items-center justify-between">
                        <span class="text-indigo-500">Powered by Gemini AI</span>
                        <span data-role="ai-updated" class="<?php echo $hasSummary ? '' : 'hidden'; ?>">Diupdate: <?php echo $hasSummary ? date('H:i', strtotime($aiSummary['generated_at'])) . ' WIB' : ''; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        window.addEventListener('load', () => {
            setTimeout(() => document.body.classList.remove('loading'), 200);
        });
    </script>
    <script>
        const toggleFilters = document.getElementById('toggleFilters');
        const filterPanel = document.getElementById('filterPanel');
        if (toggleFilters && filterPanel) {
            let open = false;
            toggleFilters.addEventListener('click', () => {
                open = !open;
                filterPanel.classList.toggle('hidden', !open);
                filterPanel.classList.toggle('flex', open);
                toggleFilters.textContent = open ? 'Sembunyikan Filter' : 'Tampilkan Filter';
            });
        }
    </script>
    <script>
        const updateNowWib = () => {
            const now = new Date();
            const timeFmt = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            }).format(now);
            const [hh, mm] = timeFmt.split(':');
            const dayFmt = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                weekday: 'long'
            }).format(now);
            const dateFmt = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                day: '2-digit',
                month: 'long',
                year: 'numeric'
            }).format(now);
            const hourEl = document.getElementById('nowHour');
            const minEl = document.getElementById('nowMinute');
            const dayEl = document.getElementById('nowDay');
            const dateEl = document.getElementById('nowDate');
            const dayDesktopEl = document.getElementById('nowDayDesktop');
            const dateDesktopEl = document.getElementById('nowDateDesktop');
            if (hourEl) hourEl.textContent = hh || '--';
            if (minEl) minEl.textContent = mm || '--';
            if (dayEl) dayEl.textContent = dayFmt;
            if (dateEl) dateEl.textContent = dateFmt;
            if (dayDesktopEl) dayDesktopEl.textContent = dayFmt;
            if (dateDesktopEl) dateDesktopEl.textContent = dateFmt;
        };
        updateNowWib();
        setInterval(updateNowWib, 60000);
    </script>
    <?php if ($viewMode === 'week'): ?>
    <script>
        const summaryData = <?php echo json_encode($weekSummaries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        const formatIndoDate = (dateStr) => {
            const days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
            const months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            const d = new Date(dateStr + 'T00:00:00');
            return days[d.getDay()] + ', ' + d.getDate() + ' ' + months[d.getMonth()+1] + ' ' + d.getFullYear();
        };
        const updateSummary = (dateValue) => {
            const data = summaryData[dateValue];
            document.querySelectorAll('[data-role="ai-date"]').forEach((el) => {
                el.textContent = data ? formatIndoDate(dateValue) : '';
                el.classList.toggle('hidden', !data);
            });
            document.querySelectorAll('[data-role="ai-text"]').forEach((el) => {
                el.innerHTML = data ? data.summary_text : '';
                el.classList.toggle('hidden', !data);
            });
            document.querySelectorAll('[data-role="ai-updated"]').forEach((el) => {
                el.textContent = data && data.generated_at ? `Diupdate: ${data.generated_at.substring(11,16)} WIB` : '';
                el.classList.toggle('hidden', !data);
            });
            document.querySelectorAll('[data-role="ai-model"]').forEach((el) => {
                el.textContent = data && data.model_used ? data.model_used : '<?php echo $aiSummaryModel; ?>';
            });
            document.querySelectorAll('[data-role="ai-empty"]').forEach((el) => {
                el.classList.toggle('hidden', !!data);
            });
        };

        const selects = document.querySelectorAll('.ai-summary-select');
        selects.forEach((sel) => {
            sel.addEventListener('change', () => {
                updateSummary(sel.value);
                selects.forEach((other) => { if (other !== sel) other.value = sel.value; });
            });
        });
    </script>
    <?php endif; ?>
    <script>
        const lockScroll = () => {
            const y = window.scrollY || window.pageYOffset;
            document.body.dataset.scrollY = String(y);
            document.documentElement.classList.add('no-scroll');
            document.body.classList.add('no-scroll');
            document.body.style.top = `-${y}px`;
        };
        const unlockScroll = () => {
            const y = parseInt(document.body.dataset.scrollY || '0', 10);
            document.documentElement.classList.remove('no-scroll');
            document.body.classList.remove('no-scroll');
            document.body.style.top = '';
            window.scrollTo(0, y);
        };

        const aiSidebar = document.getElementById('aiSidebar');
        const aiSidebarBtn = document.getElementById('aiSidebarBtn');
        const aiSidebarClose = document.getElementById('aiSidebarClose');
        if (aiSidebar && aiSidebarBtn && aiSidebarClose) {
            const drawer = aiSidebar.querySelector('.mobile-drawer');
            const scrollArea = aiSidebar.querySelector('.drawer-scroll');
            const openAI = () => {
                aiSidebar.classList.remove('hidden');
                lockScroll();
                if (scrollArea) scrollArea.scrollTop = 0;
                setTimeout(() => drawer.classList.add('open'), 10);
            };
            const closeAI = () => {
                drawer.classList.remove('open');
                unlockScroll();
                setTimeout(() => aiSidebar.classList.add('hidden'), 200);
            };
            aiSidebarBtn.addEventListener('click', openAI);
            aiSidebarClose.addEventListener('click', closeAI);
            aiSidebar.addEventListener('click', (e) => {
                if (e.target === aiSidebar) closeAI();
            });
        }
    </script>
    <script>
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenuClose = document.getElementById('mobileMenuClose');
        if (mobileMenu && mobileMenuBtn && mobileMenuClose) {
            const drawer = mobileMenu.querySelector('.mobile-drawer');
            const openMenu = () => {
                mobileMenu.classList.remove('hidden');
                lockScroll();
                setTimeout(() => drawer.classList.add('open'), 10);
            };
            const closeMenu = () => {
                drawer.classList.remove('open');
                unlockScroll();
                setTimeout(() => mobileMenu.classList.add('hidden'), 200);
            };
            mobileMenuBtn.addEventListener('click', openMenu);
            mobileMenuClose.addEventListener('click', closeMenu);
            mobileMenu.addEventListener('click', (e) => {
                if (e.target === mobileMenu) closeMenu();
            });
        }
    </script>
</body>
</html>
