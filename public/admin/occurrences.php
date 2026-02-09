<?php
// public/admin/occurrences.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../_auth_web.php';
requireAdmin();

function nullIfEmpty($val) {
    $val = trim((string)$val);
    return $val === '' ? null : $val;
}

function wibToUtc($datetimeLocal) {
    if (!$datetimeLocal) return null;
    $value = str_replace('T', ' ', $datetimeLocal);
    if (strlen($value) === 16) {
        $value .= ':00';
    }
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $value, new DateTimeZone('Asia/Jakarta'));
    if (!$dt) return null;
    $dt->setTimezone(new DateTimeZone('UTC'));
    return $dt->format('Y-m-d H:i:s');
}

function utcToWib($utcString, $format = 'Y-m-d H:i:s') {
    if (!$utcString) return null;
    $dt = new DateTime($utcString, new DateTimeZone('UTC'));
    $dt->setTimezone(new DateTimeZone('Asia/Jakarta'));
    return $dt->format($format);
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $occId = (int)($_POST['occurrence_id'] ?? 0);
    if ($occId <= 0) {
        $error = 'Occurrence ID tidak valid.';
    } else {
        try {
            $occurrenceTime = wibToUtc(nullIfEmpty($_POST['occurrence_time'] ?? ''));

            $sql = "UPDATE event_occurrences SET
                        event_id = :event_id,
                        occurrence_time = :occurrence_time,
                        actual = :actual,
                        forecast = :forecast,
                        previous = :previous,
                        actual_to_forecast = :actual_to_forecast,
                        revised_to_previous = :revised_to_previous,
                        unit = :unit
                    WHERE occurrence_id = :occurrence_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'event_id' => (int)($_POST['event_id'] ?? 0),
                'occurrence_time' => $occurrenceTime,
                'actual' => nullIfEmpty($_POST['actual'] ?? ''),
                'forecast' => nullIfEmpty($_POST['forecast'] ?? ''),
                'previous' => nullIfEmpty($_POST['previous'] ?? ''),
                'actual_to_forecast' => nullIfEmpty($_POST['actual_to_forecast'] ?? ''),
                'revised_to_previous' => nullIfEmpty($_POST['revised_to_previous'] ?? ''),
                'unit' => nullIfEmpty($_POST['unit'] ?? ''),
                'occurrence_id' => $occId
            ]);
            $eventIdRedirect = (int)($_POST['event_id'] ?? 0);
            header('Location: occurrences?occurrence_id=&event_id=' . $eventIdRedirect);
            exit;
        } catch (Exception $e) {
            $error = 'Gagal update occurrence.';
        }
    }
}

$occurrenceId = (int)($_GET['occurrence_id'] ?? 0);
$eventId = (int)($_GET['event_id'] ?? 0);
$editId = (int)($_GET['edit_id'] ?? 0);

$params = [];
$where = [];
if ($occurrenceId > 0) {
    $where[] = 'eo.occurrence_id = :occurrence_id';
    $params['occurrence_id'] = $occurrenceId;
}
if ($eventId > 0) {
    $where[] = 'eo.event_id = :event_id';
    $params['event_id'] = $eventId;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$listSql = "
    SELECT eo.occurrence_id, eo.event_id, eo.occurrence_time, eo.actual, eo.forecast, eo.previous,
           eo.unit, eo.actual_to_forecast, ee.long_name
    FROM event_occurrences eo
    JOIN economic_events ee ON eo.event_id = ee.event_id
    $whereSql
    ORDER BY eo.occurrence_time DESC
    LIMIT 50
";
$stmt = $pdo->prepare($listSql);
$stmt->execute($params);
$occurrences = $stmt->fetchAll();

$editOcc = null;
if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM event_occurrences WHERE occurrence_id = :id LIMIT 1");
    $stmt->execute(['id' => $editId]);
    $editOcc = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Occurrences</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/theme.css">
    <style>body { font-family: 'Space Grotesk', sans-serif; }</style>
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
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Manage Occurrences</h1>
                <p class="text-sm text-gray-500">Lihat dan edit data occurrence.</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded px-3 py-2"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded px-3 py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="surface p-4 mb-6">
            <form class="flex flex-col md:flex-row gap-3 items-end" method="GET" action="occurrences">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Occurrence ID</label>
                    <input type="number" name="occurrence_id" value="<?php echo $occurrenceId ?: ''; ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm" placeholder="Occurrence ID">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Event ID</label>
                    <input type="number" name="event_id" value="<?php echo $eventId ?: ''; ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm" placeholder="Event ID">
                </div>
                <button class="bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded">Filter</button>
                <a href="occurrences" class="text-sm text-gray-500 hover:text-blue-700">Reset</a>
            </form>
        </div>

        <?php if ($editOcc): ?>
            <div class="surface p-5 mb-6">
                <div class="text-sm font-semibold text-gray-800 mb-3">Edit Occurrence ID: <?php echo (int)$editOcc['occurrence_id']; ?></div>
                <form method="POST" action="occurrences?edit_id=<?php echo (int)$editOcc['occurrence_id']; ?>">
                    <input type="hidden" name="occurrence_id" value="<?php echo (int)$editOcc['occurrence_id']; ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Event ID</label>
                            <input type="number" name="event_id" value="<?php echo (int)$editOcc['event_id']; ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Occurrence Time</label>
                            <input type="datetime-local" name="occurrence_time" value="<?php echo htmlspecialchars(utcToWib($editOcc['occurrence_time'], 'Y-m-d\TH:i')); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Actual</label>
                            <input type="text" name="actual" value="<?php echo htmlspecialchars($editOcc['actual']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Forecast</label>
                            <input type="text" name="forecast" value="<?php echo htmlspecialchars($editOcc['forecast']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Previous</label>
                            <input type="text" name="previous" value="<?php echo htmlspecialchars($editOcc['previous']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Unit</label>
                            <input type="text" name="unit" value="<?php echo htmlspecialchars($editOcc['unit']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Actual to Forecast</label>
                            <input type="text" name="actual_to_forecast" value="<?php echo htmlspecialchars($editOcc['actual_to_forecast']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Revised to Previous</label>
                            <input type="text" name="revised_to_previous" value="<?php echo htmlspecialchars($editOcc['revised_to_previous']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-2">
                        <button type="submit" class="bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded">Simpan</button>
                        <a href="occurrences?occurrence_id=&event_id=<?php echo (int)($editOcc['event_id'] ?? 0); ?>" class="text-sm text-gray-600 hover:text-blue-700">Batal</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="surface p-4">
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm min-w-[780px]">
                    <thead class="text-xs text-gray-500 uppercase border-b">
                        <tr>
                            <th class="py-2 text-left">Occurrence ID</th>
                            <th class="py-2 text-left">Event</th>
                            <th class="py-2 text-left">Time</th>
                            <th class="py-2 text-right">Actual</th>
                            <th class="py-2 text-right">Forecast</th>
                            <th class="py-2 text-right">Previous</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if (empty($occurrences)): ?>
                            <tr><td class="py-3 text-gray-500" colspan="7">Tidak ada data.</td></tr>
                        <?php else: ?>
                            <?php foreach ($occurrences as $oc): ?>
                                <tr class="text-gray-700">
                                    <td class="py-2 font-mono"><?php echo (int)$oc['occurrence_id']; ?></td>
                                    <td class="py-2">
                                        <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($oc['long_name']); ?></div>
                                        <div class="text-xs text-gray-500">Event ID: <?php echo (int)$oc['event_id']; ?></div>
                                    </td>
                                    <td class="py-2"><?php echo utcToWib($oc['occurrence_time'], 'd M Y H:i'); ?> WIB</td>
                                    <td class="py-2 text-right"><?php echo htmlspecialchars($oc['actual']); ?></td>
                                    <td class="py-2 text-right"><?php echo htmlspecialchars($oc['forecast']); ?></td>
                                    <td class="py-2 text-right"><?php echo htmlspecialchars($oc['previous']); ?></td>
                                    <td class="py-2 text-right">
                                        <a href="occurrences?edit_id=<?php echo (int)$oc['occurrence_id']; ?>" class="text-xs bg-blue-50 text-blue-700 border border-blue-200 px-2 py-1 rounded">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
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
