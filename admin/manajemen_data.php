<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: ../auth/login.html");
    exit;
}

if (($_SESSION["role"] ?? "") !== "admin") {
    http_response_code(403);
    exit("Akses ditolak. Halaman ini hanya dapat diakses oleh admin.");
}

$idAdmin = (int) $_SESSION["id_user"];
$stmtAdmin = mysqli_prepare(
    $conn,
    "SELECT nama, role, status_akun FROM users WHERE id_user = ? LIMIT 1"
);

if (!$stmtAdmin) {
    error_log(mysqli_error($conn));
    http_response_code(500);
    exit("Data admin tidak dapat dimuat.");
}

mysqli_stmt_bind_param($stmtAdmin, "i", $idAdmin);
mysqli_stmt_execute($stmtAdmin);
$admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAdmin));
mysqli_stmt_close($stmtAdmin);

if (!$admin || $admin["role"] !== "admin" || $admin["status_akun"] !== "aktif") {
    session_unset();
    session_destroy();
    header("Location: ../auth/login.html");
    exit;
}

$resultKategori = mysqli_query(
    $conn,
    "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC"
);

if (!$resultKategori) {
    error_log(mysqli_error($conn));
    http_response_code(500);
    exit("Daftar kategori tidak dapat dimuat.");
}

$resultPengguna = mysqli_query(
    $conn,
    "SELECT id_user, nama, email, role, status_akun
     FROM users
     ORDER BY nama ASC"
);

if (!$resultPengguna) {
    error_log(mysqli_error($conn));
    http_response_code(500);
    exit("Daftar pengguna tidak dapat dimuat.");
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="../">
    <title>Kategori &amp; Pengguna | Lumora</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="assets/css/dashboard_admin.css">
    <link rel="stylesheet" href="assets/css/admin_sidebar.css">
</head>
<body class="bg-[#f9f9f8] text-[#1a1c1c]">
    <aside class="sidebar">
        <div>
            <div class="sidebar-brand">
                <a href="index.html">
                    <span class="brand-name">LUMORA</span>
                    <span class="brand-subtitle">Galeri Seni • Workspace</span>
                </a>
                <div class="admin-profile">
                    <div class="profile-icon">
                        <span class="material-symbols-outlined">person</span>
                    </div>
                    <div class="profile-info">
                        <strong><?= h($admin["nama"]) ?></strong>
                        <span>Admin Kurasi</span>
                    </div>
                    <span class="admin-badge">Admin</span>
                </div>
            </div>
            <div class="sidebar-navigation">
                <p class="navigation-title">Navigasi Kuratorial</p>
                <nav>
                    <a href="admin/dashboard_admin.php" class="sidebar-link">
                        <span class="material-symbols-outlined">grid_view</span>
                        <span>Ringkasan</span>
                    </a>
                    <a href="admin/moderasi_seni.php" class="sidebar-link">
                        <span class="material-symbols-outlined">verified</span>
                        <span>Moderasi Seni</span>
                    </a>
                    <a href="admin/manajemen_data.php" class="sidebar-link active" aria-current="page">
                        <span class="material-symbols-outlined">category</span>
                        <span>Kategori &amp; Pengguna</span>
                    </a>
                </nav>
            </div>
        </div>
        <div class="sidebar-footer">
            <div class="archive-status">
                <span class="status-dot"></span>
                <span>Arsip Terbuka</span>
                <small>v2.4 Curatorial</small>
            </div>
            <a href="auth/logout.php" class="logout-link">
                <span class="material-symbols-outlined">logout</span>
                Keluar ke Galeri Publik
            </a>
        </div>
    </aside>

    <div class="admin-main min-h-screen">
        <main class="p-8 max-w-7xl mx-auto">
            <p class="text-xs uppercase tracking-[0.2em] text-stone-500">Manajemen</p>
            <h1 class="font-serif text-4xl mt-2 mb-8">Kategori &amp; Pengguna</h1>

            <section id="kategori-karya" class="bg-white border border-stone-200 rounded-xl p-6 mb-8">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="font-serif text-2xl">Kategori Karya</h2>
                        <p class="text-sm text-stone-500 mt-1">Daftar kategori yang tersedia di galeri.</p>
                    </div>
                    <span class="text-sm text-stone-500"><?= mysqli_num_rows($resultKategori) ?> kategori</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs uppercase tracking-wider text-stone-500 border-b border-stone-200">
                            <tr>
                                <th class="py-3 pr-4">ID</th>
                                <th class="py-3">Nama Kategori</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($resultKategori) === 0): ?>
                                <tr><td colspan="2" class="py-5 text-stone-500">Belum ada kategori.</td></tr>
                            <?php else: ?>
                                <?php while ($kategori = mysqli_fetch_assoc($resultKategori)): ?>
                                    <tr class="border-b border-stone-100 last:border-0">
                                        <td class="py-4 pr-4"><?= h($kategori["id_kategori"]) ?></td>
                                        <td class="py-4 font-medium"><?= h($kategori["nama_kategori"]) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="pengguna" class="bg-white border border-stone-200 rounded-xl p-6">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="font-serif text-2xl">Pengguna &amp; Akses</h2>
                        <p class="text-sm text-stone-500 mt-1">Daftar akun, peran, dan status akses.</p>
                    </div>
                    <span class="text-sm text-stone-500"><?= mysqli_num_rows($resultPengguna) ?> pengguna</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs uppercase tracking-wider text-stone-500 border-b border-stone-200">
                            <tr>
                                <th class="py-3 pr-4">Nama</th>
                                <th class="py-3 pr-4">Email</th>
                                <th class="py-3 pr-4">Peran</th>
                                <th class="py-3">Status Akun</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($resultPengguna) === 0): ?>
                                <tr><td colspan="4" class="py-5 text-stone-500">Belum ada pengguna.</td></tr>
                            <?php else: ?>
                                <?php while ($pengguna = mysqli_fetch_assoc($resultPengguna)): ?>
                                    <tr class="border-b border-stone-100 last:border-0">
                                        <td class="py-4 pr-4 font-medium"><?= h($pengguna["nama"]) ?></td>
                                        <td class="py-4 pr-4"><?= h($pengguna["email"]) ?></td>
                                        <td class="py-4 pr-4"><?= h(ucfirst($pengguna["role"])) ?></td>
                                        <td class="py-4"><?= h(ucfirst($pengguna["status_akun"])) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
