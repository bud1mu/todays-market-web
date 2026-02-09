<?php
// public/detail.php

require_once '../config/database.php';
require_once '../src/Models/EventModel.php';
require_once './_auth_web.php';

requireLogin();

// 1. Ambil ID dari URL
$id = $_GET['id'] ?? null;

if (!$id) {
    die("Event ID tidak ditemukan.");
}

// 2. Ambil Data
$eventModel = new EventModel($pdo);
$detail = $eventModel->getOccurrenceDetail($id);

if (!$detail) {
    die("Data event tidak ditemukan di database.");
}

// 3. Ambil History berdasarkan Event ID induknya
$history = $eventModel->getEventHistory($detail['event_id'], 12); // Ambil 12 history terakhir

// --- HELPER FUNCTIONS (Sama seperti index.php) ---
function getStarSVG($isActive) {
    $color = $isActive ? 'text-gray-800' : 'text-gray-300';
    return '<svg class="w-4 h-4 '.$color.' fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
}

function renderStars($importance) {
    $activeCount = 1;
    if ($importance === 'medium') $activeCount = 2;
    if ($importance === 'high') $activeCount = 3;
    $html = '<div class="flex gap-0.5">'; 
    for ($i = 1; $i <= 3; $i++) $html .= getStarSVG($i <= $activeCount);
    $html .= '</div>';
    return $html;
}

function formatVal($val, $unit) {
    if ($val === null) return '-';
    return '<span class="tabular-nums">' . (float)$val . '</span><span class="text-xs ml-0.5 text-gray-500 font-normal">' . $unit . '</span>';
}

function formatIndoDate($dateStr) {
    $months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($dateStr);
    $dayNum = date('j', $ts);
    $monthName = $months[date('n', $ts)];
    $year = date('Y', $ts);
    return "$dayNum $monthName $year";
}

function translateCycleSuffix($suffix) {
    if (!$suffix) return '';
    $key = strtoupper(trim($suffix));
    if ($key === 'MOM') return 'Bulan ke Bulan';
    if ($key === 'YOY') return 'Tahun ke Tahun';
    return $suffix;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $detail['event_name']; ?> - Today's Market</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php $assetBase = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'); ?>
    <link rel="stylesheet" href="<?php echo $assetBase; ?>/assets/theme.css">
    <style>body { font-family: 'Space Grotesk', sans-serif; }</style>
</head>
<body class="min-h-screen pb-12">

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

    <div id="mobileMenu" class="mobile-overlay hidden">
        <div class="mobile-drawer">
            <div class="p-5 border-b border-gray-200 flex items-center justify-between">
                <span class="text-lg font-semibold text-gray-800">Menu</span>
                <button id="mobileMenuClose" class="w-9 h-9 rounded-full border border-gray-200 text-gray-600 hover:text-blue-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="p-5 flex flex-col gap-3 text-sm">
                <a href="../beranda" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Beranda</a>
                <a href="../api_key" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">API Key</a>
                <a href="../pengaturan" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Pengaturan</a>
                <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="../admin" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Admin</a>
                <?php endif; ?>
                <a href="../logout" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Keluar</a>
            </div>
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 fade-up">
        
        <a href="../" class="inline-flex items-center text-sm text-gray-500 hover:text-blue-600 mb-4 transition">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Kembali ke Kalender
        </a>

        <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-6">
            <?php echo $detail['event_name']; ?>
            <?php if (!empty($detail['event_cycle_suffix'])): ?>
                (<?php echo translateCycleSuffix($detail['event_cycle_suffix']); ?>)
            <?php endif; ?>
        </h1>

        <div class="flex flex-col lg:flex-row gap-8">
            
            <div class="w-full lg:w-2/3 space-y-8">
                
                <div class="bg-white p-6 rounded-lg border border-gray-200 shadow-sm">
                    <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-3">Tentang Peristiwa Ini</h3>
                    <div class="text-gray-700 leading-relaxed text-sm">
                        <?php 
                            if (!empty($detail['description'])) {
                                echo nl2br($detail['description']); 
                            } else {
                                echo "Belum ada deskripsi tersedia untuk peristiwa ekonomi ini.";
                            }
                        ?>
                    </div>
                </div>

                <div>
                    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Riwayat Penerbitan
                    </h3>
                    <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
                        <div class="sm:hidden divide-y divide-gray-100">
                            <?php foreach($history as $hist): ?>
                                <div class="px-4 py-3">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="text-sm font-semibold text-gray-800 truncate">
                                                <?php echo formatIndoDate($hist['time_wib']); ?>
                                            </div>
                                            <div class="text-[11px] text-gray-500">
                                                <?php echo date('H:i', strtotime($hist['time_wib'])); ?> WIB
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <?php 
                                                $color = 'text-gray-900';
                                                if ($hist['actual'] !== null) {
                                                    if ($hist['actual_to_forecast'] == 'positive') $color = 'text-green-600';
                                                    if ($hist['actual_to_forecast'] == 'negative') $color = 'text-red-600';
                                                }
                                            ?>
                                            <div class="text-[10px] text-gray-500">Aktual</div>
                                            <div class="text-sm font-bold tabular-nums <?php echo $color; ?>"><?php echo formatVal($hist['actual'], $hist['unit']); ?></div>
                                        </div>
                                    </div>
                                    <div class="mt-2 flex flex-wrap gap-3 text-[11px] text-gray-600">
                                        <div class="flex items-baseline gap-1">
                                            <span class="text-gray-500">Perkiraan:</span>
                                            <span class="font-semibold text-gray-700 tabular-nums"><?php echo formatVal($hist['forecast'], $hist['unit']); ?></span>
                                        </div>
                                        <div class="flex items-baseline gap-1">
                                            <span class="text-gray-500">Sebelumnya:</span>
                                            <span class="font-semibold text-gray-700 tabular-nums"><?php echo formatVal($hist['previous'], $hist['unit']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <table class="hidden sm:table w-full text-left border-collapse min-w-[600px] text-xs sm:text-sm">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr class="text-xs font-semibold text-gray-500 uppercase">
                                    <th class="py-3 px-4">Tanggal Penerbitan</th>
                                    <th class="py-3 px-4 text-center">Waktu</th>
                                    <th class="py-3 px-4 text-right">Aktual</th>
                                    <th class="py-3 px-4 text-right">Perkiraan</th>
                                    <th class="py-3 px-4 text-right">Sebelum</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                <?php foreach($history as $hist): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="py-3 px-4 font-medium text-gray-700">
                                        <?php echo formatIndoDate($hist['time_wib']); ?>
                                    </td>
                                    <td class="py-3 px-4 text-center text-gray-500 font-mono text-xs">
                                        <?php echo date('H:i', strtotime($hist['time_wib'])); ?>
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold tabular-nums whitespace-nowrap">
                                        <?php 
                                            $color = 'text-gray-900';
                                            if ($hist['actual'] !== null) {
                                                if ($hist['actual_to_forecast'] == 'positive') $color = 'text-green-600';
                                                if ($hist['actual_to_forecast'] == 'negative') $color = 'text-red-600';
                                            }
                                        ?>
                                        <span class="<?php echo $color; ?>"><?php echo formatVal($hist['actual'], $hist['unit']); ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-right text-gray-600 tabular-nums whitespace-nowrap"><?php echo formatVal($hist['forecast'], $hist['unit']); ?></td>
                                    <td class="py-3 px-4 text-right text-gray-500 tabular-nums whitespace-nowrap"><?php echo formatVal($hist['previous'], $hist['unit']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <div class="w-full lg:w-1/3">
                
                <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
                    <div class="bg-gray-50 px-4 py-3 border-b border-gray-200">
                        <h4 class="text-sm font-bold text-gray-700">Informasi Event</h4>
                    </div>
                    <div class="p-4 space-y-4">
                        
                        <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                            <span class="text-sm text-gray-500">Tingkat Kepentingan:</span>
                            <div class="flex items-center gap-1">
                                <?php echo renderStars($detail['importance']); ?>
                            </div>
                        </div>

                        <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                            <span class="text-sm text-gray-500">Negara:</span>
                            <div class="flex items-center gap-2">
                                <img src="https://flagcdn.com/24x18/<?php echo strtolower($detail['iso_code']); ?>.png" width="20" class="rounded-sm">
                                <span class="text-sm font-semibold text-gray-800"><?php echo $detail['country_name']; ?></span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                            <span class="text-sm text-gray-500">Mata Uang:</span>
                            <span class="text-sm font-bold text-gray-800 bg-gray-100 px-2 py-0.5 rounded"><?php echo $detail['currency']; ?></span>
                        </div>

                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-500">Sumber:</span>
                            <?php if (!empty($detail['source_url'])): ?>
                                <a href="<?php echo $detail['source_url']; ?>" target="_blank" class="text-sm text-blue-600 hover:underline truncate max-w-[150px]">
                                    <?php echo $detail['source_name'] ?? 'Lihat Sumber'; ?>
                                </a>
                            <?php else: ?>
                                <span class="text-sm text-gray-800"><?php echo $detail['source_name'] ?? '-'; ?></span>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>

                <div class="mt-6 bg-blue-50 border border-blue-100 rounded-lg p-4">
                    <h4 class="text-xs font-bold text-blue-800 uppercase mb-2">Terbitan Terbaru</h4>
                    <div class="text-lg font-bold text-gray-800">
                        <?php echo formatIndoDate($detail['time_wib']); ?>
                    </div>
                    <div class="text-sm text-gray-600 mt-1">
                        Pukul <?php echo date('H:i', strtotime($detail['time_wib'])); ?> WIB
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenuClose = document.getElementById('mobileMenuClose');
        if (mobileMenu && mobileMenuBtn && mobileMenuClose) {
            const drawer = mobileMenu.querySelector('.mobile-drawer');
            const openMenu = () => {
                mobileMenu.classList.remove('hidden');
                setTimeout(() => drawer.classList.add('open'), 10);
            };
            const closeMenu = () => {
                drawer.classList.remove('open');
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
