<?php
// public/api_key.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_auth_web.php';
requireLogin();

$apiKeyRow = null;
try {
    $stmt = $pdo->prepare("SELECT key_plain, key_prefix, created_at FROM api_keys WHERE user_id = :uid AND status = 'active' ORDER BY created_at DESC LIMIT 1");
    $stmt->execute(['uid' => $_SESSION['user_id']]);
    $apiKeyRow = $stmt->fetch();
} catch (Exception $e) {
    $apiKeyRow = null;
}

$createdOn = $apiKeyRow && !empty($apiKeyRow['created_at'])
    ? date('d M Y', strtotime($apiKeyRow['created_at']))
    : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Keys - Today's Market</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/theme.css">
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

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 fade-up">
        <div class="flex flex-col gap-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-semibold text-gray-900">API Keys</h1>
                    <p class="text-sm text-gray-500 mt-1">Kelola API key untuk aplikasi mobile atau integrasi lainnya.</p>
                </div>
                <button id="openCreate" class="text-xs font-semibold bg-blue-600 text-white px-4 py-2 rounded-full shadow hover:bg-blue-700 w-full sm:w-fit">Create API key</button>
            </div>

            <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden">
                <div class="hidden sm:grid grid-cols-12 text-xs uppercase tracking-widest text-gray-500 px-5 py-3 border-b border-gray-200 bg-gray-50">
                    <div class="sm:col-span-6">Key</div>
                    <div class="sm:col-span-3">Created on</div>
                    <div class="sm:col-span-3">Aksi</div>
                </div>
                <div id="keyTableBody" class="divide-y divide-gray-100">
                    <?php if ($apiKeyRow && !empty($apiKeyRow['key_plain'])): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-12 items-start sm:items-center px-5 py-4 text-sm gap-3 sm:gap-0">
                            <div class="sm:col-span-6">
                                <div class="text-[11px] text-gray-500 mb-1">API Key</div>
                                <div class="font-mono text-xs bg-gray-50 border border-gray-200 rounded px-2 py-2 text-gray-700 break-all sm:break-normal sm:truncate sm:max-w-[420px]" title="<?php echo htmlspecialchars($apiKeyRow['key_plain'], ENT_QUOTES); ?>" data-key="<?php echo htmlspecialchars($apiKeyRow['key_plain'], ENT_QUOTES); ?>">
                                    <?php echo htmlspecialchars($apiKeyRow['key_plain']); ?>
                                </div>
                            </div>
                            <div class="sm:col-span-3 text-gray-700">
                                <div class="text-[11px] text-gray-500 mb-1 sm:hidden">Created on</div>
                                <?php echo htmlspecialchars($createdOn); ?>
                            </div>
                            <div class="sm:col-span-3">
                                <div class="text-[11px] text-gray-500 mb-2 sm:hidden">Aksi</div>
                                <div class="flex items-center gap-2">
                                    <button id="copyBtn" data-key="<?php echo htmlspecialchars($apiKeyRow['key_plain'], ENT_QUOTES); ?>" class="text-xs bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded">Salin</button>
                                    <button id="deleteBtn" class="text-xs bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 px-3 py-1 rounded">Hapus</button>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="px-5 py-6 text-sm text-gray-500">Belum ada API key. Klik “Create API key”.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="text-xs text-gray-500">
                Catatan: Membuat API key baru akan menggantikan API key lama.
            </div>
        </div>
    </div>

    <div id="modal" class="fixed inset-0 hidden items-center justify-center bg-black/40 backdrop-blur-sm z-50">
        <div class="w-full max-w-md bg-white border border-gray-200 rounded-2xl p-5 shadow-xl">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-900">Create API key</h2>
                <button id="closeModal" class="text-gray-400 hover:text-gray-700">✕</button>
            </div>
            <form id="keyForm" class="space-y-4">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Email</label>
                    <input type="email" name="email" required value="<?php echo htmlspecialchars($_SESSION['email'] ?? '', ENT_QUOTES); ?>" class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Password</label>
                    <input type="password" name="password" required class="w-full bg-gray-50 border border-gray-200 text-gray-700 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white font-semibold text-sm py-2 rounded hover:bg-blue-700">Generate</button>
            </form>
            <div id="keyResult" class="mt-4 text-sm"></div>
        </div>
    </div>

    <script>
        const openCreate = document.getElementById('openCreate');
        const modal = document.getElementById('modal');
        const closeModal = document.getElementById('closeModal');
        const form = document.getElementById('keyForm');
        const result = document.getElementById('keyResult');
        const keyTableBody = document.getElementById('keyTableBody');

        openCreate.addEventListener('click', () => {
            result.textContent = '';
            result.className = 'mt-4 text-sm';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });

        closeModal.addEventListener('click', () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            result.textContent = 'Memproses...';
            result.className = 'mt-4 text-sm text-gray-500';
            const payload = {
                email: form.email.value.trim(),
                password: form.password.value
            };
            try {
                const res = await fetch('api/v1/auth/create_key', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!res.ok) {
                    result.textContent = data.message || 'Gagal membuat API key.';
                    result.className = 'mt-4 text-sm text-red-600';
                    return;
                }
                result.textContent = data.message || 'API key berhasil dibuat.';
                result.className = 'mt-4 text-sm text-green-600';
                modal.classList.add('hidden');
                modal.classList.remove('flex');

                const apiKey = data.data.api_key || '';
                const createdOn = new Date().toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                renderKeyRow(apiKey, createdOn);
            } catch (err) {
                result.textContent = 'Terjadi error jaringan.';
                result.className = 'mt-4 text-sm text-red-600';
            }
        });

        function renderKeyRow(apiKey, createdOn) {
            keyTableBody.innerHTML = `
                <div class="grid grid-cols-12 items-center px-5 py-4 text-sm">
                    <div class="col-span-6">
                        <div class="text-[11px] text-gray-500 mb-1">API Key</div>
                        <div class="font-mono text-xs bg-gray-50 border border-gray-200 rounded px-2 py-2 text-gray-700 max-w-[420px] truncate" title="${apiKey}" data-key="${apiKey}">
                            ${apiKey}
                        </div>
                    </div>
                    <div class="col-span-3 text-gray-700">${createdOn}</div>
                    <div class="col-span-3 flex items-center gap-2">
                        <button id="copyBtn" data-key="${apiKey}" class="text-xs bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded">Salin</button>
                        <button id="deleteBtn" class="text-xs bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 px-3 py-1 rounded">Hapus</button>
                    </div>
                </div>
            `;

            const copyBtn = document.getElementById('copyBtn');
            const deleteBtn = document.getElementById('deleteBtn');
            copyBtn.addEventListener('click', () => copyKey(copyBtn.dataset.key, copyBtn));
            deleteBtn.addEventListener('click', () => deleteKey(deleteBtn));
        }

        function renderEmpty() {
            keyTableBody.innerHTML = '<div class="px-5 py-6 text-sm text-gray-500">Belum ada API key. Klik “Create API key”.</div>';
        }

        async function deleteKey(buttonEl) {
            const confirmDel = confirm('Hapus API key ini?');
            if (!confirmDel) return;
            buttonEl.textContent = 'Menghapus...';
            buttonEl.disabled = true;
            try {
                const res = await fetch('api/v1/auth/delete_key', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ confirm: true })
                });
                const data = await res.json();
                if (!res.ok) {
                    alert(data.message || 'Gagal menghapus API key.');
                } else {
                    renderEmpty();
                }
            } catch (e) {
                alert('Terjadi error jaringan.');
            } finally {
                buttonEl.disabled = false;
                buttonEl.textContent = 'Hapus';
            }
        }

        function copyKey(value, buttonEl) {
            const text = value || '';
            if (!text) return;
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(() => {
                    buttonEl.textContent = 'Copied';
                    setTimeout(() => { buttonEl.textContent = 'Salin'; }, 1200);
                });
                return;
            }
            const temp = document.createElement('input');
            temp.value = text;
            document.body.appendChild(temp);
            temp.select();
            temp.setSelectionRange(0, 99999);
            document.execCommand('copy');
            document.body.removeChild(temp);
            buttonEl.textContent = 'Copied';
            setTimeout(() => { buttonEl.textContent = 'Salin'; }, 1200);
        }

        const existingCopyBtn = document.getElementById('copyBtn');
        if (existingCopyBtn) {
            existingCopyBtn.addEventListener('click', () => copyKey(existingCopyBtn.dataset.key, existingCopyBtn));
        }
        const existingDeleteBtn = document.getElementById('deleteBtn');
        if (existingDeleteBtn) {
            existingDeleteBtn.addEventListener('click', () => deleteKey(existingDeleteBtn));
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
