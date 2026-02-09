<?php
// public/admin/users.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../_auth_web.php';
requireAdmin();

$success = '';
$error = '';

$filterEmail = trim($_GET['email'] ?? '');
$filterRole = $_GET['role'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$detailId = (int)($_GET['user_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $targetId = (int)($_POST['user_id'] ?? 0);

    try {
        if ($targetId > 0 && $action === 'update_status') {
            $newStatus = $_POST['status'] ?? '';
            if (!in_array($newStatus, ['active', 'blocked'], true)) {
                $error = 'Status tidak valid.';
            } else {
                $stmt = $pdo->prepare("UPDATE users SET status = :status WHERE user_id = :id");
                $stmt->execute(['status' => $newStatus, 'id' => $targetId]);
                $success = 'Status user berhasil diperbarui.';
                $detailId = $targetId;
            }
        } elseif ($targetId > 0 && $action === 'reset_password') {
            $newPassword = trim($_POST['new_password'] ?? '');
            if (strlen($newPassword) < 6) {
                $error = 'Password minimal 6 karakter.';
            } else {
                $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE user_id = :id");
                $stmt->execute(['hash' => $hash, 'id' => $targetId]);
                $success = 'Password user berhasil direset.';
                $detailId = $targetId;
            }
        } elseif ($targetId > 0 && $action === 'revoke_keys') {
            $stmt = $pdo->prepare("DELETE FROM api_keys WHERE user_id = :id");
            $stmt->execute(['id' => $targetId]);
            $success = 'Semua API key user berhasil dicabut.';
            $detailId = $targetId;
        }
    } catch (Exception $e) {
        $error = 'Terjadi kesalahan saat memproses aksi.';
    }
}

$where = [];
$params = [];
if ($filterEmail !== '') {
    $where[] = 'u.email LIKE :email';
    $params['email'] = '%' . $filterEmail . '%';
}
if (in_array($filterRole, ['user', 'admin'], true)) {
    $where[] = 'u.role = :role';
    $params['role'] = $filterRole;
}
if (in_array($filterStatus, ['active', 'blocked'], true)) {
    $where[] = 'u.status = :status';
    $params['status'] = $filterStatus;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$listSql = "
    SELECT u.user_id, u.email, u.role, u.status, u.created_at, u.last_login, lr.last_request
    FROM users u
    LEFT JOIN (
        SELECT user_id, MAX(created_at) AS last_request
        FROM api_request_logs
        GROUP BY user_id
    ) lr ON lr.user_id = u.user_id
    $whereSql
    ORDER BY u.created_at DESC
    LIMIT 50
";
$stmt = $pdo->prepare($listSql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$detailUser = null;
$detailStats = [
    'api_keys' => 0,
    'requests' => 0,
    'last_request' => null
];

if ($detailId > 0) {
    $stmt = $pdo->prepare("SELECT user_id, email, role, status, created_at, last_login FROM users WHERE user_id = :id LIMIT 1");
    $stmt->execute(['id' => $detailId]);
    $detailUser = $stmt->fetch();

    if ($detailUser) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM api_keys WHERE user_id = :id");
        $stmt->execute(['id' => $detailId]);
        $detailStats['api_keys'] = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM api_request_logs WHERE user_id = :id");
        $stmt->execute(['id' => $detailId]);
        $detailStats['requests'] = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT MAX(created_at) FROM api_request_logs WHERE user_id = :id");
        $stmt->execute(['id' => $detailId]);
        $detailStats['last_request'] = $stmt->fetchColumn();
    }
}

$queryBase = [
    'email' => $filterEmail,
    'role' => $filterRole,
    'status' => $filterStatus
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Users</title>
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
                <h1 class="text-2xl font-bold text-gray-800">Manage Users</h1>
                <p class="text-sm text-gray-500">Kelola akun user dan aktivitas API.</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded px-3 py-2"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded px-3 py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="surface p-4 mb-6">
            <form class="flex flex-col md:flex-row gap-3 items-end" method="GET" action="users">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs text-gray-500 mb-1">Email</label>
                    <input type="text" name="email" value="<?php echo htmlspecialchars($filterEmail); ?>" class="w-full border border-gray-200 rounded px-3 py-2 text-sm" placeholder="Cari email">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Role</label>
                    <select name="role" class="border border-gray-200 rounded px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        <option value="user" <?php echo $filterRole === 'user' ? 'selected' : ''; ?>>User</option>
                        <option value="admin" <?php echo $filterRole === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Status</label>
                    <select name="status" class="border border-gray-200 rounded px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        <option value="active" <?php echo $filterStatus === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="blocked" <?php echo $filterStatus === 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                    </select>
                </div>
                <button class="bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded">Filter</button>
                <a href="users" class="text-sm text-gray-500 hover:text-blue-700">Reset</a>
            </form>
        </div>

        <?php if ($detailUser): ?>
        <div class="surface p-5 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="text-sm text-gray-500">User Detail</div>
                    <div class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($detailUser['email']); ?></div>
                    <div class="text-sm text-gray-600 mt-1">User ID: <?php echo (int)$detailUser['user_id']; ?> · Role: <?php echo htmlspecialchars($detailUser['role']); ?> · Status: <?php echo htmlspecialchars($detailUser['status']); ?></div>
                    <div class="text-sm text-gray-600 mt-1">Last Login: <?php echo $detailUser['last_login'] ? date('d M Y H:i:s', strtotime($detailUser['last_login'])) : '-'; ?></div>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" action="users?<?php echo http_build_query(array_filter($queryBase)); ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="user_id" value="<?php echo (int)$detailUser['user_id']; ?>">
                        <input type="hidden" name="status" value="<?php echo $detailUser['status'] === 'active' ? 'blocked' : 'active'; ?>">
                        <button class="text-xs <?php echo $detailUser['status'] === 'active' ? 'bg-red-50 text-red-600 border border-red-200 hover:bg-red-100' : 'bg-green-50 text-green-700 border border-green-200 hover:bg-green-100'; ?> px-3 py-1 rounded">
                            <?php echo $detailUser['status'] === 'active' ? 'Blokir' : 'Aktifkan'; ?>
                        </button>
                    </form>
                    <form method="POST" action="users?<?php echo http_build_query(array_filter($queryBase)); ?>">
                        <input type="hidden" name="action" value="revoke_keys">
                        <input type="hidden" name="user_id" value="<?php echo (int)$detailUser['user_id']; ?>">
                        <button class="text-xs bg-gray-50 text-gray-700 border border-gray-200 hover:bg-gray-100 px-3 py-1 rounded">Revoke API Key</button>
                    </form>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4 text-sm">
                <div class="bg-gray-50 border border-gray-200 rounded p-3">
                    <div class="text-xs text-gray-500">Total API Key</div>
                    <div class="text-lg font-semibold text-gray-800"><?php echo $detailStats['api_keys']; ?></div>
                </div>
                <div class="bg-gray-50 border border-gray-200 rounded p-3">
                    <div class="text-xs text-gray-500">Total Request API</div>
                    <div class="text-lg font-semibold text-gray-800"><?php echo $detailStats['requests']; ?></div>
                </div>
                <div class="bg-gray-50 border border-gray-200 rounded p-3">
                    <div class="text-xs text-gray-500">Last Request</div>
                    <div class="text-sm font-semibold text-gray-800"><?php echo $detailStats['last_request'] ? date('d M Y H:i:s', strtotime($detailStats['last_request'])) : '-'; ?></div>
                </div>
            </div>
            <form method="POST" action="users?<?php echo http_build_query(array_filter($queryBase)); ?>" class="mt-4 flex flex-col sm:flex-row gap-3">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" value="<?php echo (int)$detailUser['user_id']; ?>">
                <div class="flex-1">
                    <label class="block text-xs text-gray-500 mb-1">Reset Password</label>
                    <input type="password" name="new_password" class="w-full border border-gray-200 rounded px-3 py-2 text-sm" placeholder="Password baru">
                </div>
                <div class="flex items-end">
                    <button class="bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded">Simpan</button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <div class="surface p-5">
            <div class="text-sm font-semibold text-gray-800 mb-3">Daftar Users</div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm min-w-[760px]">
                    <thead class="text-xs text-gray-500 uppercase border-b">
                        <tr>
                            <th class="py-2 text-left">User ID</th>
                            <th class="py-2 text-left">Email</th>
                            <th class="py-2 text-left">Role</th>
                            <th class="py-2 text-left">Status</th>
                            <th class="py-2 text-left">Created</th>
                            <th class="py-2 text-left">Last Login</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if (empty($users)): ?>
                            <tr><td class="py-3 text-gray-500" colspan="7">Belum ada user.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                                <?php
                                    $detailLink = array_merge($queryBase, ['user_id' => $u['user_id']]);
                                ?>
                                <tr class="text-gray-700">
                                    <td class="py-2"><?php echo (int)$u['user_id']; ?></td>
                                    <td class="py-2"><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td class="py-2"><?php echo htmlspecialchars($u['role']); ?></td>
                                    <td class="py-2"><?php echo htmlspecialchars($u['status']); ?></td>
                                    <td class="py-2"><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                                    <td class="py-2"><?php echo $u['last_login'] ? date('d M Y H:i', strtotime($u['last_login'])) : '-'; ?></td>
                                    <td class="py-2 text-right">
                                        <a href="users?<?php echo http_build_query(array_filter($detailLink)); ?>" class="text-xs text-blue-600 hover:underline">Detail</a>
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
