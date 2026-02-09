<?php
// public/admin/api_monitoring.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../_auth_web.php';
requireAdmin();

$range = $_GET['range'] ?? '7d';
$interval = $_GET['interval'] ?? '1h';
$isAjax = isset($_GET['ajax']) && $_GET['ajax'] === '1';
$recentStatus = $_GET['status_code'] ?? '';
$recentUserId = $_GET['user_id'] ?? '';
$recentFrom = $_GET['date_from'] ?? '';
$recentTo = $_GET['date_to'] ?? '';
$rangeSql = $range === '30d' ? "INTERVAL 30 DAY" : ($range === '7d' ? "INTERVAL 7 DAY" : "INTERVAL 1 DAY");
$timeExpr = "created_at";
$nowLocal = "NOW()";
$rangeWhereBase = $range === '24h'
    ? "$timeExpr >= DATE($nowLocal)"
    : "$timeExpr >= DATE_SUB($nowLocal, $rangeSql)";
$rangeWhere = str_replace('created_at', 'api_request_logs.created_at', $rangeWhereBase);
$rangeWhereL = str_replace('created_at', 'l.created_at', $rangeWhereBase);
$chartTitle = $range === '24h' ? 'Request per Jam' : 'Request per Hari';

try {
    $totalReq = (int)$pdo->query("SELECT COUNT(*) FROM api_request_logs WHERE $rangeWhere")->fetchColumn();
    $errorReq = (int)$pdo->query("SELECT COUNT(*) FROM api_request_logs WHERE $rangeWhere AND status_code >= 400")->fetchColumn();
    $avgLatency = (int)$pdo->query("SELECT IFNULL(AVG(latency_ms),0) FROM api_request_logs WHERE $rangeWhere")->fetchColumn();

    $topEndpoints = $pdo->query("
        SELECT endpoint, COUNT(*) AS total
        FROM api_request_logs
        WHERE $rangeWhere
        GROUP BY endpoint
        ORDER BY total DESC
        LIMIT 6
    ")->fetchAll();

    $topUsers = $pdo->query("
        SELECT u.email, COUNT(*) AS total
        FROM api_request_logs l
        LEFT JOIN users u ON l.user_id = u.user_id
        WHERE $rangeWhereL
        GROUP BY l.user_id
        ORDER BY total DESC
        LIMIT 6
    ")->fetchAll();

    $recentWhere = [];
    $recentParams = [];
    if ($recentStatus !== '') {
        $recentWhere[] = 'l.status_code = :status_code';
        $recentParams['status_code'] = (int)$recentStatus;
    }
    if ($recentUserId !== '') {
        $recentWhere[] = 'l.user_id = :user_id';
        $recentParams['user_id'] = (int)$recentUserId;
    }
    if ($recentFrom !== '') {
        $recentWhere[] = 'l.created_at >= :date_from';
        $recentParams['date_from'] = $recentFrom . ' 00:00:00';
    }
    if ($recentTo !== '') {
        $recentWhere[] = 'l.created_at <= :date_to';
        $recentParams['date_to'] = $recentTo . ' 23:59:59';
    }
    $recentWhereSql = $recentWhere ? ('WHERE ' . implode(' AND ', $recentWhere)) : '';
    $recentStmt = $pdo->prepare("
        SELECT l.created_at, l.endpoint, l.method, l.status_code, l.latency_ms, l.user_agent, l.ip_address, u.email, l.user_id
        FROM api_request_logs l
        LEFT JOIN users u ON l.user_id = u.user_id
        $recentWhereSql
        ORDER BY l.created_at DESC
        LIMIT 50
    ");
    $recentStmt->execute($recentParams);
    $recent = $recentStmt->fetchAll();

    if ($range === '24h') {
        $interval = in_array($interval, ['15m', '30m', '1h'], true) ? $interval : '1h';
        if ($interval === '15m') {
            $bucketExpr = "DATE_FORMAT($timeExpr, '%Y-%m-%d %H:%i:00')";
            $groupExpr = "CONCAT(DATE($timeExpr),' ',LPAD(HOUR($timeExpr),2,'0'),':',LPAD(FLOOR(MINUTE($timeExpr)/15)*15,2,'0'),':00')";
            $labelFormat = '%H:%i';
            $chartTitle = 'Request per 15 Menit';
            $intervalMinutes = 15;
        } elseif ($interval === '30m') {
            $bucketExpr = "DATE_FORMAT($timeExpr, '%Y-%m-%d %H:%i:00')";
            $groupExpr = "CONCAT(DATE($timeExpr),' ',LPAD(HOUR($timeExpr),2,'0'),':',LPAD(FLOOR(MINUTE($timeExpr)/30)*30,2,'0'),':00')";
            $labelFormat = '%H:%i';
            $chartTitle = 'Request per 30 Menit';
            $intervalMinutes = 30;
        } else {
            $bucketExpr = "DATE_FORMAT($timeExpr, '%Y-%m-%d %H:00:00')";
            $groupExpr = "DATE_FORMAT($timeExpr, '%Y-%m-%d %H:00:00')";
            $labelFormat = '%H:%i';
            $chartTitle = 'Request per Jam';
            $intervalMinutes = 60;
        }

        $chartRows = $pdo->query("
            SELECT $groupExpr AS bucket, COUNT(*) AS total
            FROM api_request_logs
            WHERE $rangeWhere
            GROUP BY bucket
            ORDER BY bucket ASC
        ")->fetchAll();

        // Lengkapi bucket agar semua interval tampil di sumbu X
        $map = [];
        foreach ($chartRows as $r) {
            $map[$r['bucket']] = (int)$r['total'];
        }

        $end = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        $minutes = (int)$end->format('i');
        $floored = $minutes - ($minutes % $intervalMinutes);
        $end->setTime((int)$end->format('H'), $floored, 0);
        $start = new DateTime('today', new DateTimeZone('Asia/Jakarta'));

        $chartRows = [];
        $cursor = clone $start;
        while ($cursor <= $end) {
            $bucket = $cursor->format('Y-m-d H:i:00');
            $chartRows[] = [
                'bucket' => $bucket,
                'total' => $map[$bucket] ?? 0
            ];
            $cursor->modify('+' . $intervalMinutes . ' minutes');
        }
    } else {
        $chartRows = $pdo->query("
            SELECT DATE($timeExpr) AS bucket, COUNT(*) AS total
            FROM api_request_logs
            WHERE $rangeWhere
            GROUP BY DATE($timeExpr)
            ORDER BY bucket ASC
        ")->fetchAll();
    }

    $maxTotal = 0;
    foreach ($chartRows as $r) {
        if ((int)$r['total'] > $maxTotal) $maxTotal = (int)$r['total'];
    }

    $chartLabels = [];
    $chartValues = [];
    foreach ($chartRows as $r) {
        $label = $range === '24h' ? date('H:i', strtotime($r['bucket'])) : date('d M', strtotime($r['bucket']));
        $chartLabels[] = $label;
        $chartValues[] = (int)$r['total'];
    }
} catch (Exception $e) {
    $totalReq = $errorReq = $avgLatency = 0;
    $topEndpoints = [];
    $topUsers = [];
    $recent = [];
    $chartRows = [];
    $maxTotal = 0;
    $chartLabels = [];
    $chartValues = [];
}

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode([
        'totalReq' => $totalReq,
        'errorReq' => $errorReq,
        'avgLatency' => $avgLatency,
        'chartLabels' => $chartLabels,
        'chartValues' => $chartValues,
        'range' => $range,
        'interval' => $interval,
        'chartTitle' => $chartTitle
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - API Monitoring</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/theme.css">
    <style>
        body { font-family: 'Space Grotesk', sans-serif; }
    </style>
</head>
<body class="min-h-screen">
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
                    <a href="../beranda" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">Beranda</a>
                    <a href="../api_key" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">API Key</a>
                    <a href="../pengaturan" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">Pengaturan</a>
                    <a href="." class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">Admin</a>
                    <a href="../logout" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">Keluar</a>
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
                <a href="." class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Admin</a>
                <a href="../logout" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Keluar</a>
            </div>
        </div>
    </div>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 fade-up">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">API Monitoring</h1>
                <p class="text-sm text-gray-500">Pantau request API user.</p>
            </div>
            <form method="GET" action="api_monitoring" class="flex items-center gap-2 text-sm">
                <label class="text-gray-500">Range</label>
                <select name="range" onchange="this.form.submit()" class="border border-gray-200 rounded px-3 py-1.5">
                    <option value="24h" <?php echo $range === '24h' ? 'selected' : ''; ?>>24 Jam</option>
                    <option value="7d" <?php echo $range === '7d' ? 'selected' : ''; ?>>7 Hari</option>
                    <option value="30d" <?php echo $range === '30d' ? 'selected' : ''; ?>>30 Hari</option>
                </select>
                <?php if ($range === '24h'): ?>
                <label class="text-gray-500 ml-2">Interval</label>
                <select name="interval" onchange="this.form.submit()" class="border border-gray-200 rounded px-3 py-1.5">
                    <option value="15m" <?php echo $interval === '15m' ? 'selected' : ''; ?>>15 Menit</option>
                    <option value="30m" <?php echo $interval === '30m' ? 'selected' : ''; ?>>30 Menit</option>
                    <option value="1h" <?php echo $interval === '1h' ? 'selected' : ''; ?>>1 Jam</option>
                </select>
                <?php endif; ?>
            </form>
        </div>
        <div class="surface p-5 mb-6">
            <div class="text-sm font-semibold text-gray-800 mb-4"><?php echo $chartTitle; ?></div>
            <?php if (empty($chartRows)): ?>
                <div class="text-sm text-gray-500">Belum ada data.</div>
            <?php else: ?>
                <?php $pointWidth = $range === '24h' ? 48 : 60; ?>
                <?php $chartWidth = max(720, count($chartRows) * $pointWidth); ?>
                <div class="w-full overflow-x-auto">
                    <div class="min-w-[720px]" style="width: <?php echo $chartWidth; ?>px; height: 240px;">
                        <canvas id="requestChart" width="<?php echo $chartWidth; ?>" height="240"></canvas>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="surface p-5">
                <div class="text-xs text-gray-500">Total Request</div>
                <div class="text-2xl font-bold text-gray-800 mt-1" id="statTotal"><?php echo $totalReq; ?></div>
            </div>
            <div class="surface p-5">
                <div class="text-xs text-gray-500">Error (4xx/5xx)</div>
                <div class="text-2xl font-bold text-gray-800 mt-1" id="statError"><?php echo $errorReq; ?></div>
            </div>
            <div class="surface p-5">
                <div class="text-xs text-gray-500">Avg Latency (ms)</div>
                <div class="text-2xl font-bold text-gray-800 mt-1" id="statLatency"><?php echo $avgLatency; ?></div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
            <div class="surface p-5">
                <div class="text-sm font-semibold text-gray-800 mb-3">Top Endpoints</div>
                <ul class="space-y-2 text-sm text-gray-700">
                    <?php if (empty($topEndpoints)): ?>
                        <li class="text-gray-500">Belum ada data.</li>
                    <?php else: ?>
                        <?php foreach ($topEndpoints as $row): ?>
                            <li class="flex justify-between">
                                <span class="font-mono"><?php echo htmlspecialchars($row['endpoint']); ?></span>
                                <span class="text-gray-500"><?php echo (int)$row['total']; ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="surface p-5">
                <div class="text-sm font-semibold text-gray-800 mb-3">Top Users</div>
                <ul class="space-y-2 text-sm text-gray-700">
                    <?php if (empty($topUsers)): ?>
                        <li class="text-gray-500">Belum ada data.</li>
                    <?php else: ?>
                        <?php foreach ($topUsers as $row): ?>
                            <li class="flex justify-between">
                                <span><?php echo htmlspecialchars($row['email'] ?? 'Unauthorized'); ?></span>
                                <span class="text-gray-500"><?php echo (int)$row['total']; ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>


        <div class="surface p-5 mt-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-3">
                <div class="text-sm font-semibold text-gray-800">Recent Requests</div>
                <form method="GET" action="api_monitoring" class="flex flex-wrap items-end gap-2 text-xs text-gray-600">
                    <input type="hidden" name="range" value="<?php echo htmlspecialchars($range); ?>">
                    <?php if ($range === '24h'): ?>
                        <input type="hidden" name="interval" value="<?php echo htmlspecialchars($interval); ?>">
                    <?php endif; ?>
                    <div>
                        <label class="block text-[10px] uppercase mb-1">Status</label>
                        <input type="number" name="status_code" value="<?php echo htmlspecialchars($recentStatus); ?>" class="border border-gray-200 rounded px-2 py-1 w-24" placeholder="200">
                    </div>
                    <div>
                        <label class="block text-[10px] uppercase mb-1">User ID</label>
                        <input type="number" name="user_id" value="<?php echo htmlspecialchars($recentUserId); ?>" class="border border-gray-200 rounded px-2 py-1 w-24" placeholder="1">
                    </div>
                    <div>
                        <label class="block text-[10px] uppercase mb-1">Dari</label>
                        <input type="date" name="date_from" value="<?php echo htmlspecialchars($recentFrom); ?>" class="border border-gray-200 rounded px-2 py-1">
                    </div>
                    <div>
                        <label class="block text-[10px] uppercase mb-1">Sampai</label>
                        <input type="date" name="date_to" value="<?php echo htmlspecialchars($recentTo); ?>" class="border border-gray-200 rounded px-2 py-1">
                    </div>
                    <div class="flex items-center gap-2">
                        <button class="bg-blue-600 text-white px-3 py-1 rounded">Filter</button>
                        <a href="api_monitoring?range=<?php echo urlencode($range); ?><?php echo $range === '24h' ? '&interval=' . urlencode($interval) : ''; ?>" class="text-gray-500 hover:text-blue-700">Reset</a>
                    </div>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm min-w-[980px]">
                    <thead class="text-xs text-gray-500 uppercase border-b">
                        <tr>
                            <th class="py-2 text-left">Time</th>
                            <th class="py-2 text-left">Endpoint</th>
                            <th class="py-2 text-left">User</th>
                            <th class="py-2 text-left">IP</th>
                            <th class="py-2 text-left">User Agent</th>
                            <th class="py-2 text-right">Status</th>
                            <th class="py-2 text-right">Latency</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if (empty($recent)): ?>
                            <tr><td class="py-3 text-gray-500" colspan="7">Belum ada request.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recent as $r): ?>
                                <tr class="text-gray-700">
                                    <td class="py-2"><?php echo date('d M Y H:i:s', strtotime($r['created_at'])); ?></td>
                                    <td class="py-2 font-mono"><?php echo htmlspecialchars($r['endpoint']); ?></td>
                                    <td class="py-2">
                                        <div class="text-xs text-gray-500">#<?php echo (int)$r['user_id']; ?></div>
                                        <?php echo htmlspecialchars($r['email'] ?? 'Unauthorized'); ?>
                                    </td>
                                    <td class="py-2 font-mono text-xs text-gray-600"><?php echo htmlspecialchars($r['ip_address'] ?? '-'); ?></td>
                                    <td class="py-2 text-xs text-gray-600 max-w-[260px] truncate" title="<?php echo htmlspecialchars($r['user_agent'] ?? '-'); ?>">
                                        <?php echo htmlspecialchars($r['user_agent'] ?? '-'); ?>
                                    </td>
                                    <td class="py-2 text-right"><?php echo (int)$r['status_code']; ?></td>
                                    <td class="py-2 text-right"><?php echo $r['latency_ms'] !== null ? (int)$r['latency_ms'] . ' ms' : '-'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script>
        const labels = <?php echo json_encode($chartLabels); ?>;
        const values = <?php echo json_encode($chartValues); ?>;
        const range = <?php echo json_encode($range); ?>;
        const interval = <?php echo json_encode($interval); ?>;
        const canvas = document.getElementById('requestChart');
        let chartInstance = null;
        const buildChart = (labels, values) => {
            if (!canvas || !labels.length) return;
            const ctx = canvas.getContext('2d');
            if (chartInstance) chartInstance.destroy();
            chartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'Request',
                        data: values,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.12)',
                        pointBackgroundColor: '#2563eb',
                        pointRadius: 4,
                        pointHoverRadius: 5,
                        tension: 0.3,
                        fill: true
                    }]
                },
                options: {
                    responsive: false,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            enabled: true,
                            backgroundColor: '#111827',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            displayColors: false,
                            padding: 8
                        }
                    },
                    scales: {
                        x: {
                            ticks: {
                                color: '#6b7280',
                                maxRotation: 0,
                                minRotation: 0,
                                autoSkip: false
                            },
                            grid: { display: false }
                        },
                        y: {
                            ticks: { color: '#6b7280', precision: 0 },
                            grid: { color: '#f1f5f9' },
                            beginAtZero: true
                        }
                    }
                }
            });
        };
        buildChart(labels, values);

        const refreshData = async () => {
            try {
                const params = new URLSearchParams({ range, interval, ajax: '1' });
                const res = await fetch(`api_monitoring?${params.toString()}`, { cache: 'no-store' });
                if (!res.ok) return;
                const data = await res.json();
                if (Array.isArray(data.chartLabels) && Array.isArray(data.chartValues)) {
                    buildChart(data.chartLabels, data.chartValues);
                }
                const totalEl = document.getElementById('statTotal');
                const errorEl = document.getElementById('statError');
                const latencyEl = document.getElementById('statLatency');
                if (totalEl) totalEl.textContent = data.totalReq ?? totalEl.textContent;
                if (errorEl) errorEl.textContent = data.errorReq ?? errorEl.textContent;
                if (latencyEl) latencyEl.textContent = data.avgLatency ?? latencyEl.textContent;
            } catch (e) {
                // ignore
            }
        };
        setInterval(refreshData, 30000);
    </script>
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
