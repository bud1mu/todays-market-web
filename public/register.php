<?php
// public/register.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_auth_web.php';

if (isLoggedIn()) {
    redirectTo('beranda');
}

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch()) {
                $error = 'Email sudah terdaftar.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $pdo->prepare("
                    INSERT INTO users (email, password_hash, full_name, role, status)
                    VALUES (:email, :password_hash, :full_name, 'user', 'blocked')
                ");
                $ins->execute([
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'full_name' => $fullName
                ]);
                $success = 'Registrasi berhasil. Akun menunggu persetujuan admin.';
            }
        } catch (Exception $e) {
            $error = 'Terjadi error server.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Today's Market</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/theme.css">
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
                    <a href="beranda" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">Beranda</a>
                    <a href="login" class="px-3 py-1 text-sm font-semibold text-gray-700 hover:text-blue-700">Masuk</a>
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
                <a href="login" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-blue-50 hover:text-blue-700">Masuk</a>
            </div>
        </div>
    </div>

    <div class="max-w-md mx-auto px-4 sm:px-6 lg:px-8 py-10 fade-up">
        <div class="surface p-6">
            <h1 class="text-xl font-bold text-gray-800 mb-4">Daftar Akun</h1>
            <form id="registerForm" method="POST" action="" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-1">Nama Lengkap</label>
                    <input type="text" name="full_name" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-1">Email</label>
                    <input type="email" name="email" required class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-1">Password</label>
                    <input type="password" name="password" required minlength="6" class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded">Daftar</button>
            </form>
            <div id="registerResult" class="mt-4 text-sm <?php echo $error ? 'text-red-600' : ($success ? 'text-green-600' : ''); ?>">
                <?php echo $error ? htmlspecialchars($error) : htmlspecialchars($success); ?>
            </div>
            <div class="mt-6 text-xs text-gray-500">
                Sudah punya akun? <a href="login" class="text-blue-600 hover:underline">Masuk di sini</a>.
            </div>
        </div>
    </div>

    <!-- Register diproses via PHP agar sederhana -->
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
