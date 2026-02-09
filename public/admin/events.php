<?php
// public/admin/events.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../_auth_web.php';
requireAdmin();

function nullIfEmpty($val) {
    $val = trim((string)$val);
    return $val === '' ? null : $val;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eventId = (int)($_POST['event_id'] ?? 0);
    if ($eventId <= 0) {
        $error = 'Event ID tidak valid.';
    } else {
        try {
            $sql = "UPDATE economic_events SET
                        country_id = :country_id,
                        long_name = :long_name,
                        short_name = :short_name,
                        category = :category,
                        currency = :currency,
                        importance = :importance,
                        description = :description,
                        source_name = :source_name,
                        source_url = :source_url,
                        event_cycle_suffix = :event_cycle_suffix
                    WHERE event_id = :event_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'country_id' => nullIfEmpty($_POST['country_id'] ?? null),
                'long_name' => nullIfEmpty($_POST['long_name'] ?? ''),
                'short_name' => nullIfEmpty($_POST['short_name'] ?? ''),
                'category' => nullIfEmpty($_POST['category'] ?? ''),
                'currency' => nullIfEmpty($_POST['currency'] ?? ''),
                'importance' => nullIfEmpty($_POST['importance'] ?? ''),
                'description' => nullIfEmpty($_POST['description'] ?? ''),
                'source_name' => nullIfEmpty($_POST['source_name'] ?? ''),
                'source_url' => nullIfEmpty($_POST['source_url'] ?? ''),
                'event_cycle_suffix' => nullIfEmpty($_POST['event_cycle_suffix'] ?? ''),
                'event_id' => $eventId
            ]);
            $success = 'Event berhasil diperbarui.';
        } catch (Exception $e) {
            $error = 'Gagal update event.';
        }
    }
}

$eventIdFilter = (int)($_GET['event_id'] ?? 0);
$query = trim($_GET['query'] ?? '');
$countryId = (int)($_GET['country_id'] ?? 0);
$editId = (int)($_GET['edit_id'] ?? 0);

$countries = $pdo->query("SELECT country_id, name FROM countries ORDER BY name ASC")->fetchAll();

$params = [];
$where = [];
if ($eventIdFilter > 0) {
    $where[] = 'ee.event_id = :event_id';
    $params['event_id'] = $eventIdFilter;
}
if ($query !== '') {
    $tokens = preg_split('/\s+/', $query);
    $tokenClauses = [];
    foreach ($tokens as $i => $token) {
        if ($token === '') continue;
        $keyLong = 'ql' . $i;
        $keyShort = 'qs' . $i;
        $tokenClauses[] = "(ee.long_name LIKE :$keyLong OR ee.short_name LIKE :$keyShort)";
        $params[$keyLong] = '%' . $token . '%';
        $params[$keyShort] = '%' . $token . '%';
    }
    if ($tokenClauses) {
        $where[] = '(' . implode(' AND ', $tokenClauses) . ')';
    }
}
if ($countryId > 0) {
    $where[] = 'ee.country_id = :country_id';
    $params['country_id'] = $countryId;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$listSql = "
    SELECT ee.event_id, ee.long_name, ee.short_name, ee.category, ee.currency, ee.importance,
           ee.event_cycle_suffix, ee.updated_at, c.name AS country_name
    FROM economic_events ee
    LEFT JOIN countries c ON ee.country_id = c.country_id
    $whereSql
    ORDER BY ee.updated_at DESC
    LIMIT 50
";
$events = [];
try {
    $stmt = $pdo->prepare($listSql);
    $stmt->execute($params);
    $events = $stmt->fetchAll();
} catch (Exception $e) {
    $error = $error ?: 'Gagal memuat data event. Coba kurangi filter.';
}

$editEvent = null;
if ($editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM economic_events WHERE event_id = :id LIMIT 1");
    $stmt->execute(['id' => $editId]);
    $editEvent = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Events</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Manage Events</h1>
                <p class="text-sm text-gray-500">Lihat dan edit data economic events.</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded px-3 py-2"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded px-3 py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="surface p-4 mb-6">
            <form class="flex flex-col md:flex-row gap-3 items-end" method="GET" action="events">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Event ID</label>
                    <input type="number" name="event_id" value="<?php echo $eventIdFilter ?: ''; ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm" placeholder="Event ID">
                </div>
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs text-gray-500 mb-1">Cari</label>
                    <input type="text" name="query" value="<?php echo htmlspecialchars($query); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm" placeholder="Cari nama events">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Negara</label>
                    <select name="country_id" class="border border-gray-200 rounded px-3 py-2 text-sm">
                        <option value="0">Semua</option>
                        <?php foreach ($countries as $c): ?>
                            <option value="<?php echo (int)$c['country_id']; ?>" <?php echo $countryId == (int)$c['country_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded">Filter</button>
                <a href="events" class="text-sm text-gray-500 hover:text-blue-700">Reset</a>
            </form>
        </div>

        <?php if ($editEvent): ?>
            <div class="surface p-5 mb-6">
                <div class="text-sm font-semibold text-gray-800 mb-3">Edit Event ID: <?php echo (int)$editEvent['event_id']; ?></div>
                <form method="POST" action="events?edit_id=<?php echo (int)$editEvent['event_id']; ?>">
                    <input type="hidden" name="event_id" value="<?php echo (int)$editEvent['event_id']; ?>">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Long Name</label>
                            <input type="text" name="long_name" value="<?php echo htmlspecialchars($editEvent['long_name']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm" required>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Short Name</label>
                            <input type="text" name="short_name" value="<?php echo htmlspecialchars($editEvent['short_name']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Country</label>
                            <select name="country_id" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                                <option value="">-</option>
                                <?php foreach ($countries as $c): ?>
                                    <option value="<?php echo (int)$c['country_id']; ?>" <?php echo (int)$editEvent['country_id'] === (int)$c['country_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Category</label>
                            <input type="text" name="category" value="<?php echo htmlspecialchars($editEvent['category']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Currency</label>
                            <input type="text" name="currency" value="<?php echo htmlspecialchars($editEvent['currency']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Importance</label>
                            <input type="text" name="importance" value="<?php echo htmlspecialchars($editEvent['importance']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Event Cycle Suffix</label>
                            <input type="text" name="event_cycle_suffix" value="<?php echo htmlspecialchars($editEvent['event_cycle_suffix']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Source Name</label>
                            <input type="text" name="source_name" value="<?php echo htmlspecialchars($editEvent['source_name']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs text-gray-500 mb-1">Source URL</label>
                            <input type="text" name="source_url" value="<?php echo htmlspecialchars($editEvent['source_url']); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs text-gray-500 mb-1">Description</label>
                            <textarea name="description" rows="3" class="w-full border border-gray-200 rounded px-3 py-2 text-sm"><?php echo htmlspecialchars($editEvent['description']); ?></textarea>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-2">
                        <button type="submit" class="bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded">Simpan</button>
                        <a href="events" class="text-sm text-gray-600 hover:text-blue-700">Batal</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="surface p-4">
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm min-w-[720px]">
                    <thead class="text-xs text-gray-500 uppercase border-b">
                        <tr>
                            <th class="py-2 text-left">ID</th>
                            <th class="py-2 text-left">Event</th>
                            <th class="py-2 text-left">Country</th>
                            <th class="py-2 text-left">Category</th>
                            <th class="py-2 text-left">Importance</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if (empty($events)): ?>
                            <tr><td class="py-3 text-gray-500" colspan="6">Tidak ada data.</td></tr>
                        <?php else: ?>
                            <?php foreach ($events as $ev): ?>
                                <tr class="text-gray-700">
                                    <td class="py-2 font-mono"><?php echo (int)$ev['event_id']; ?></td>
                                    <td class="py-2">
                                        <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($ev['long_name']); ?></div>
                                        <div class="text-xs text-gray-500"><?php echo htmlspecialchars($ev['short_name']); ?></div>
                                    </td>
                                    <td class="py-2"><?php echo htmlspecialchars($ev['country_name'] ?? '-'); ?></td>
                                    <td class="py-2"><?php echo htmlspecialchars($ev['category'] ?? '-'); ?></td>
                                    <td class="py-2"><?php echo htmlspecialchars($ev['importance'] ?? '-'); ?></td>
                                    <td class="py-2 text-right">
                                        <a href="events?edit_id=<?php echo (int)$ev['event_id']; ?>" class="text-xs bg-blue-50 text-blue-700 border border-blue-200 px-2 py-1 rounded">Edit</a>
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
