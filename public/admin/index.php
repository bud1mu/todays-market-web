<?php
// public/admin/index.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../_auth_web.php';
requireAdmin();

try {
    $totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $activeUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
    $totalKeys = (int)$pdo->query("SELECT COUNT(*) FROM api_keys")->fetchColumn();

    $users = $pdo->query("
        SELECT user_id, email, role, status, created_at
        FROM users
        ORDER BY created_at DESC
        LIMIT 8
    ")->fetchAll();

$keys = $pdo->query("
        SELECT ak.api_key_id, ak.key_prefix, ak.created_at, u.email
        FROM api_keys ak
        JOIN users u ON ak.user_id = u.user_id
        ORDER BY ak.created_at DESC
        LIMIT 8
    ")->fetchAll();
} catch (Exception $e) {
    $totalUsers = $activeUsers = $totalKeys = 0;
    $users = [];
    $keys = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Today's Market</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Admin Dashboard</h1>
                <p class="text-sm text-gray-500">Ringkasan pengguna dan API key.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="surface p-5">
                <div class="text-xs text-gray-500">Total Users</div>
                <div class="text-2xl font-bold text-gray-800 mt-1"><?php echo $totalUsers; ?></div>
            </div>
            <div class="surface p-5">
                <div class="text-xs text-gray-500">Active Users</div>
                <div class="text-2xl font-bold text-gray-800 mt-1"><?php echo $activeUsers; ?></div>
            </div>
            <div class="surface p-5">
                <div class="text-xs text-gray-500">API Keys</div>
                <div class="text-2xl font-bold text-gray-800 mt-1"><?php echo $totalKeys; ?></div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
            <div class="surface p-5">
                <div class="text-sm font-semibold text-gray-800 mb-3">User Terbaru</div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm min-w-[560px]">
                        <thead class="text-xs text-gray-500 uppercase border-b">
                            <tr>
                                <th class="py-2 text-left">Email</th>
                                <th class="py-2 text-left">Role</th>
                                <th class="py-2 text-left">Status</th>
                                <th class="py-2 text-right">Created</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php if (empty($users)): ?>
                                <tr><td class="py-3 text-gray-500" colspan="4">Belum ada user.</td></tr>
                            <?php else: ?>
                                <?php foreach ($users as $u): ?>
                                <tr class="text-gray-700">
                                    <td class="py-2"><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td class="py-2"><?php echo htmlspecialchars($u['role']); ?></td>
                                    <td class="py-2"><?php echo htmlspecialchars($u['status']); ?></td>
                                    <td class="py-2 text-right"><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="surface p-5">
                <div class="text-sm font-semibold text-gray-800 mb-3">API Key Terbaru</div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm min-w-[520px]">
                        <thead class="text-xs text-gray-500 uppercase border-b">
                            <tr>
                                <th class="py-2 text-left">Key</th>
                                <th class="py-2 text-left">User</th>
                                <th class="py-2 text-right">Created</th>
                                <th class="py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php if (empty($keys)): ?>
                                <tr><td class="py-3 text-gray-500" colspan="3">Belum ada API key.</td></tr>
                            <?php else: ?>
                                <?php foreach ($keys as $k): ?>
                                <tr class="text-gray-700">
                                    <td class="py-2 font-mono"><?php echo htmlspecialchars($k['key_prefix']); ?>••••</td>
                                    <td class="py-2"><?php echo htmlspecialchars($k['email']); ?></td>
                                    <td class="py-2 text-right"><?php echo date('d M Y', strtotime($k['created_at'])); ?></td>
                                    <td class="py-2 text-right">
                                        <form method="POST" action="revoke_key" onsubmit="return confirm('Revoke API key ini?');">
                                            <input type="hidden" name="api_key_id" value="<?php echo (int)$k['api_key_id']; ?>">
                                            <button type="submit" class="text-xs bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 px-2 py-1 rounded">Revoke</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="flex items-center justify-between mt-6 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Manage</h1>
                <p class="text-sm text-gray-500">Mengatur Aplikasi</p>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
            <a href="users" class="surface p-5 hover:shadow-md transition">
                <div class="text-sm font-semibold text-gray-800">Manage Users</div>
                <div class="text-xs text-gray-500 mt-1">Kelola user, status, dan API key</div>
            </a>
            <a href="events" class="surface p-5 hover:shadow-md transition">
                <div class="text-sm font-semibold text-gray-800">Manage Events</div>
                <div class="text-xs text-gray-500 mt-1">Lihat dan edit data economic_events</div>
            </a>
            <a href="occurrences" class="surface p-5 hover:shadow-md transition">
                <div class="text-sm font-semibold text-gray-800">Manage Occurrences</div>
                <div class="text-xs text-gray-500 mt-1">Lihat dan edit data event_occurrences</div>
            </a>
            <a href="api_monitoring" class="surface p-5 hover:shadow-md transition">
                <div class="text-sm font-semibold text-gray-800">API Monitoring</div>
                <div class="text-xs text-gray-500 mt-1">Ringkasan request API user</div>
            </a>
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
