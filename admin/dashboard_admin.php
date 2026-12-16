
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// =====================================
// CEK HAK AKSES ADMIN
// =====================================

if (!isset($_SESSION["id_user"])) {
    header("Location: ../index.html");
    exit;
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../index.html");
    exit;
}

// Ambil data admin dari database
$id_admin = (int) $_SESSION["id_user"];

$stmtAdmin = mysqli_prepare(
    $conn,
    "SELECT id_user, nama, email, role, status_akun
     FROM users
     WHERE id_user = ?"
);

mysqli_stmt_bind_param($stmtAdmin, "i", $id_admin);
mysqli_stmt_execute($stmtAdmin);

$resultAdmin = mysqli_stmt_get_result($stmtAdmin);
$admin = mysqli_fetch_assoc($resultAdmin);

mysqli_stmt_close($stmtAdmin);

if (!$admin || $admin["role"] !== "admin" || $admin["status_akun"] !== "aktif") {
    session_unset();
    session_destroy();
    header("Location: ../auth/login.html");
    exit;
}

$namaAdmin = htmlspecialchars($admin["nama"], ENT_QUOTES, "UTF-8");

// =====================================
// FUNGSI MENGAMBIL JUMLAH DATA
// =====================================

function ambilJumlah($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $data = mysqli_fetch_assoc($result);
    return (int) ($data["total"] ?? 0);
}

// =====================================
// STATISTIK PENGGUNA
// =====================================

$totalPengguna = ambilJumlah(
    $conn,
    "SELECT COUNT(*) AS total FROM users"
);

$totalArtist = ambilJumlah(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'artist'"
);

$totalPublic = ambilJumlah(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'public'"
);

// =====================================
// STATISTIK KARYA
// =====================================

$totalKarya = ambilJumlah(
    $conn,
    "SELECT COUNT(*) AS total
     FROM karya_seni
     WHERE deleted_at IS NULL"
);

$totalApproved = ambilJumlah(
    $conn,
    "SELECT COUNT(*) AS total
     FROM karya_seni
     WHERE status_moderasi = 'approved'
     AND deleted_at IS NULL"
);

$totalPending = ambilJumlah(
    $conn,
    "SELECT COUNT(*) AS total
     FROM karya_seni
     WHERE status_moderasi = 'pending'
     AND deleted_at IS NULL"
);

$totalRejected = ambilJumlah(
    $conn,
    "SELECT COUNT(*) AS total
     FROM karya_seni
     WHERE status_moderasi = 'rejected'
     AND deleted_at IS NULL"
);

// =====================================
// JUMLAH KATEGORI
// =====================================

$totalKategori = ambilJumlah(
    $conn,
    "SELECT COUNT(*) AS total FROM kategori"
);

// =====================================
// ANTREAN MODERASI
// =====================================

$sqlPending = "
    SELECT
        ks.id_karya,
        ks.judul,
        ks.gambar,
        ks.tanggal_upload,
        u.nama AS nama_artist,
        k.nama_kategori
    FROM karya_seni ks
    LEFT JOIN users u ON ks.id_user = u.id_user
    LEFT JOIN kategori k ON ks.id_kategori = k.id_kategori
    WHERE ks.status_moderasi = 'pending'
    AND ks.deleted_at IS NULL
    ORDER BY ks.tanggal_upload DESC
    LIMIT 4
";

$resultPending = mysqli_query($conn, $sqlPending);

// =====================================
// DISTRIBUSI KATEGORI
// =====================================

$sqlKategori = "
    SELECT
        k.nama_kategori,
        COUNT(ks.id_karya) AS jumlah
    FROM kategori k
    LEFT JOIN karya_seni ks
        ON k.id_kategori = ks.id_kategori
        AND ks.status_moderasi = 'approved'
        AND ks.deleted_at IS NULL
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY jumlah DESC
";

$resultKategori = mysqli_query($conn, $sqlKategori);

$dataKategori = [];
$totalKaryaKategori = 0;

if ($resultKategori) {
    while ($row = mysqli_fetch_assoc($resultKategori)) {
        $dataKategori[] = $row;
        $totalKaryaKategori += (int) $row["jumlah"];
    }
}

// =====================================
// AKTIVITAS TERBARU
// Menggunakan data unggahan karya terbaru.
// Bukan tabel audit log.
// =====================================

$sqlAktivitas = "
    SELECT
        ks.judul,
        ks.status_moderasi,
        ks.tanggal_upload,
        u.nama AS nama_artist
    FROM karya_seni ks
    LEFT JOIN users u ON ks.id_user = u.id_user
    WHERE ks.deleted_at IS NULL
    ORDER BY ks.tanggal_upload DESC
    LIMIT 4
";

$resultAktivitas = mysqli_query($conn, $sqlAktivitas);

// =====================================
// FUNGSI FORMAT GAMBAR
// =====================================

function pathGambar($gambar)
{
    $gambar = trim((string) $gambar);

    if ($gambar === "") {
        return "";
    }

    if (preg_match("/^https?:\/\//i", $gambar)) {
        return $gambar;
    }

    if (
        strpos($gambar, "assets/") === 0 ||
        strpos($gambar, "uploads/") === 0
    ) {
        return $gambar;
    }

    return "assets/images/karya/" . ltrim($gambar, "/");
}

function waktuIndonesia($tanggal)
{
    if (empty($tanggal)) {
        return "-";
    }

    $timestamp = strtotime($tanggal);

    if (!$timestamp) {
        return "-";
    }

    return date("d M Y, H:i", $timestamp);
}

function statusLabel($status)
{
    $labels = [
        "pending" => "Menunggu Moderasi",
        "approved" => "Disetujui",
        "rejected" => "Perlu Revisi",
        "draft" => "Draft"
    ];

    return $labels[$status] ?? ucfirst($status);
}

// =====================================
// LOGOUT
// =====================================

if (isset($_GET["logout"])) {
    session_unset();
    session_destroy();

    header("Location: ../auth/login.html");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="../">

    <title>Dashboard Admin | LUMORA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="assets/css/dashboard_admin.css">
    <link rel="stylesheet" href="assets/css/admin_sidebar.css">
</head>

<body class="bg-[#f9f9f8] text-[#1a1c1c]">

<!-- =====================================
     SIDEBAR
===================================== -->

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
                    <strong><?= $namaAdmin; ?></strong>
                    <span>Admin Kurasi</span>
                </div>
                <span class="admin-badge">Admin</span>
            </div>
        </div>

        <div class="sidebar-navigation">
            <p class="navigation-title">Navigasi Kuratorial</p>
            <nav>
                <a href="admin/dashboard_admin.php" class="sidebar-link active" aria-current="page">
                    <span class="material-symbols-outlined">grid_view</span>
                    <span>Ringkasan</span>
                </a>
                <a href="admin/moderasi_seni.php" class="sidebar-link">
                    <span class="material-symbols-outlined">verified</span>
                    <span>Moderasi Seni</span>
                </a>
                <a href="admin/manajemen_data.php" class="sidebar-link">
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

<!-- =====================================
     MAIN CONTENT
===================================== -->

<div class="admin-main min-h-screen flex flex-col">

    <!-- HEADER -->

    <header class="admin-header fixed top-0 right-0 h-16 bg-white/95 backdrop-blur border-b border-stone-200 z-40 px-8 flex items-center justify-between">

        <div class="flex items-center gap-2">
            <span class="text-xs text-stone-500 uppercase tracking-widest">Portal</span>
            <span class="text-stone-300">/</span>
            <span class="text-xs font-semibold uppercase tracking-wider">Workspace Internal</span>
        </div>

        <div class="flex items-center gap-4">

            <a href="admin/moderasi_seni.php" class="relative p-2 rounded-lg hover:bg-stone-100">
                <span class="material-symbols-outlined">notifications</span>

                <?php if ($totalPending > 0): ?>
                    <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-red-600"></span>
                <?php endif; ?>
            </a>

            <a href="admin/moderasi_seni.php"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-black text-white hover:bg-stone-800 transition text-xs font-semibold">

                <span class="material-symbols-outlined text-lg">add</span>
                <span>Tinjau Karya</span>

            </a>

            <div class="w-9 h-9 rounded-full bg-black text-white flex items-center justify-center">
                <span class="material-symbols-outlined">person</span>
            </div>

        </div>
    </header>

    <main class="pt-24 px-8 py-8 flex-1">

        <!-- BANNER SAMBUTAN -->

        <section class="bg-white rounded-xl p-8 shadow-sm mb-8">

            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">

                <div class="flex items-center gap-5">

                    <div class="w-20 h-20 rounded-full bg-stone-100 flex items-center justify-center">
                        <span class="material-symbols-outlined text-4xl text-stone-500">admin_panel_settings</span>
                    </div>

                    <div>
                        <p class="text-[10px] text-stone-500 uppercase tracking-[0.25em]">
                            Pusat Kendali Administrator
                        </p>

                        <h1 class="font-serif text-3xl mt-1">
                            Selamat Datang, <?= $namaAdmin; ?>
                        </h1>

                        <p class="text-sm text-stone-500 mt-1">
                            Administrator Sistem Galeri Seni LUMORA
                        </p>
                    </div>

                </div>

                <div class="flex items-center gap-2 bg-stone-100 px-4 py-3 rounded-xl">
                    <span class="material-symbols-outlined text-stone-500">calendar_today</span>
                    <span id="live-date" class="text-xs font-semibold"></span>
                </div>

            </div>
        </section>

        <!-- STATISTIK -->

        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">

            <!-- PENGGUNA -->

            <div class="stat-card">
                <div class="flex justify-between items-start">
                    <span class="stat-label">Basis Pengguna</span>
                    <span class="material-symbols-outlined">group</span>
                </div>

                <div class="mt-5">
                    <div class="stat-value text-4xl font-light font-serif">
                        <?= number_format($totalPengguna, 0, ',', '.'); ?>
                    </div>

                    <p class="text-xs text-stone-500 mt-1">Total akun terdaftar</p>

                    <div class="mt-4 p-3 bg-stone-100 rounded-lg flex justify-between text-xs">
                        <span><?= number_format($totalArtist, 0, ',', '.'); ?> Seniman</span>
                        <span><?= number_format($totalPublic, 0, ',', '.'); ?> Publik</span>
                    </div>
                </div>
            </div>

            <!-- KARYA -->

            <div class="stat-card">
                <div class="flex justify-between items-start">
                    <span class="stat-label">Arsip Koleksi</span>
                    <span class="material-symbols-outlined">art_track</span>
                </div>

                <div class="mt-5">
                    <div class="stat-value text-4xl font-light font-serif">
                        <?= number_format($totalKarya, 0, ',', '.'); ?>
                    </div>

                    <p class="text-xs text-stone-500 mt-1">Total karya yang tersimpan</p>

                    <div class="mt-4 p-3 bg-stone-100 rounded-lg text-xs">
                        <?= number_format($totalApproved, 0, ',', '.'); ?> karya telah disetujui
                    </div>
                </div>
            </div>

            <!-- MODERASI -->

            <div class="stat-card">
                <div class="flex justify-between items-start">
                    <span class="stat-label text-red-700">Tindakan Diperlukan</span>
                    <span class="material-symbols-outlined text-red-700">priority_high</span>
                </div>

                <div class="mt-5">
                    <div class="stat-value text-4xl font-light font-serif text-red-700">
                        <?= number_format($totalPending, 0, ',', '.'); ?>
                    </div>

                    <p class="text-xs text-stone-500 mt-1">Karya menunggu moderasi</p>

                    <a href="admin/moderasi_seni.php"
                       class="mt-4 p-3 bg-red-50 rounded-lg flex justify-between items-center text-xs text-red-800">
                        <span>Buka antrean moderasi</span>
                        <span class="material-symbols-outlined text-base">arrow_forward</span>
                    </a>
                </div>
            </div>

            <!-- KATEGORI -->

            <div class="stat-card">
                <div class="flex justify-between items-start">
                    <span class="stat-label">Taksonomi Kurasi</span>
                    <span class="material-symbols-outlined">category</span>
                </div>

                <div class="mt-5">
                    <div class="stat-value text-4xl font-light font-serif">
                        <?= number_format($totalKategori, 0, ',', '.'); ?>
                    </div>

                    <p class="text-xs text-stone-500 mt-1">Kategori terdaftar</p>

                    <a href="admin/manajemen_data.php#kategori-karya"
                       class="mt-4 p-3 bg-stone-100 rounded-lg flex justify-between items-center text-xs">
                        <span>Kelola kategori</span>
                        <span class="material-symbols-outlined text-base">arrow_forward</span>
                    </a>
                </div>
            </div>

        </section>

        <!-- AKSI CEPAT -->

        <section class="bg-white rounded-xl p-6 shadow-sm mb-8">

            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">

                <div>
                    <h2 class="font-semibold">Aksi Cepat Administrator</h2>
                    <p class="text-xs text-stone-500 mt-1">
                        Jalur pintas pengelolaan sistem LUMORA
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">

                    <a href="admin/moderasi_seni.php" class="quick-action dark">
                        <span class="material-symbols-outlined">checklist</span>
                        <span>Moderasi (<?= $totalPending; ?>)</span>
                    </a>

                    <a href="admin/manajemen_data.php#pengguna" class="quick-action">
                        <span class="material-symbols-outlined">manage_accounts</span>
                        <span>Akun Pengguna</span>
                    </a>

                    <a href="admin/manajemen_data.php#kategori-karya" class="quick-action">
                        <span class="material-symbols-outlined">new_label</span>
                        <span>Kategori</span>
                    </a>

                    <a href="admin/moderasi_seni.php#daftar-karya" class="quick-action">
                        <span class="material-symbols-outlined">palette</span>
                        <span>Kelola Karya</span>
                    </a>

                </div>
            </div>
        </section>

        <!-- ANTREAN MODERASI -->

        <section class="bg-white rounded-xl p-6 shadow-sm mb-8">

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6">

                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-red-600"></span>
                        <h2 class="font-serif text-2xl">Antrean Moderasi</h2>
                    </div>

                    <p class="text-xs text-stone-500 mt-1">
                        Karya terbaru yang menunggu pemeriksaan administrator
                    </p>
                </div>

                <a href="admin/moderasi_seni.php" class="text-xs font-semibold hover:underline">
                    Buka Seluruh Antrean (<?= $totalPending; ?>)
                    <span class="material-symbols-outlined text-sm align-middle">chevron_right</span>
                </a>

            </div>

            <div class="overflow-x-auto">

                <table class="w-full text-left min-w-[850px]">

                    <thead>
                        <tr class="bg-stone-100 text-stone-500 text-[10px] uppercase tracking-wider">
                            <th class="py-3 px-4 rounded-l-lg">Gambar</th>
                            <th class="py-3 px-4">Judul Karya</th>
                            <th class="py-3 px-4">Seniman</th>
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4">Tanggal Upload</th>
                            <th class="py-3 px-4 rounded-r-lg">Status</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-stone-100">

                    <?php if ($resultPending && mysqli_num_rows($resultPending) > 0): ?>

                        <?php while ($karya = mysqli_fetch_assoc($resultPending)): ?>

                            <tr class="hover:bg-stone-50 transition">

                                <td class="py-4 px-4">
                                    <div class="w-16 h-16 rounded-lg overflow-hidden bg-stone-100">

                                        <?php if (!empty($karya["gambar"])): ?>
                                            <img
                                                src="<?= htmlspecialchars(pathGambar($karya["gambar"]), ENT_QUOTES, 'UTF-8'); ?>"
                                                alt="Gambar karya"
                                                class="w-full h-full object-cover"
                                            >
                                        <?php else: ?>
                                            <div class="w-full h-full flex items-center justify-center">
                                                <span class="material-symbols-outlined text-stone-400">image</span>
                                            </div>
                                        <?php endif; ?>

                                    </div>
                                </td>

                                <td class="py-4 px-4">
                                    <p class="font-serif italic text-sm">
                                        <?= htmlspecialchars($karya["judul"], ENT_QUOTES, "UTF-8"); ?>
                                    </p>
                                </td>

                                <td class="py-4 px-4 text-sm">
                                    <?= htmlspecialchars($karya["nama_artist"] ?? "-", ENT_QUOTES, "UTF-8"); ?>
                                </td>

                                <td class="py-4 px-4">
                                    <span class="px-3 py-1 rounded-full bg-stone-100 text-xs">
                                        <?= htmlspecialchars($karya["nama_kategori"] ?? "-", ENT_QUOTES, "UTF-8"); ?>
                                    </span>
                                </td>

                                <td class="py-4 px-4 text-xs text-stone-500">
                                    <?= htmlspecialchars(waktuIndonesia($karya["tanggal_upload"]), ENT_QUOTES, "UTF-8"); ?>
                                </td>

                                <td class="py-4 px-4">
                                    <a href="admin/moderasi_seni.php?id=<?= (int) $karya["id_karya"]; ?>"
                                       class="inline-flex items-center gap-1 px-3 py-2 rounded-lg bg-black text-white text-xs hover:bg-stone-700">
                                        Tinjau
                                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                                    </a>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="py-10 text-center text-sm text-stone-500">
                                Belum ada karya yang menunggu moderasi.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </section>

        <!-- DISTRIBUSI KATEGORI DAN AKTIVITAS -->

        <section class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">

            <!-- DISTRIBUSI KATEGORI -->

            <div class="bg-white rounded-xl p-6 shadow-sm">

                <div class="flex items-center justify-between mb-2">
                    <h2 class="font-serif text-2xl">Distribusi Kategori</h2>
                    <span class="text-[10px] text-stone-500 uppercase tracking-widest">
                        <?= $totalKaryaKategori; ?> Karya
                    </span>
                </div>

                <p class="text-xs text-stone-500 mb-6">
                    Jumlah karya yang telah disetujui berdasarkan kategori
                </p>

                <?php if (count($dataKategori) > 0): ?>

                    <div class="space-y-5">

                        <?php foreach ($dataKategori as $kategori): ?>

                            <?php
                            $jumlah = (int) $kategori["jumlah"];

                            $persentase = $totalKaryaKategori > 0
                                ? ($jumlah / $totalKaryaKategori) * 100
                                : 0;
                            ?>

                            <div>

                                <div class="flex justify-between items-center mb-2 text-sm">

                                    <span class="font-medium">
                                        <?= htmlspecialchars($kategori["nama_kategori"], ENT_QUOTES, "UTF-8"); ?>
                                    </span>

                                    <span class="text-xs text-stone-500">
                                        <?= $jumlah; ?> karya (<?= round($persentase); ?>%)
                                    </span>

                                </div>

                                <div class="w-full h-2 rounded-full bg-stone-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-stone-800"
                                        style="width: <?= $persentase; ?>%">
                                    </div>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="text-sm text-stone-500 text-center py-10">
                        Belum ada kategori yang tersedia.
                    </p>

                <?php endif; ?>

                <div class="mt-7 pt-4 border-t border-stone-100 flex justify-between items-center">
                    <span class="text-xs text-stone-500">Total karya disetujui</span>
                    <strong class="text-sm"><?= $totalApproved; ?> karya</strong>
                </div>

            </div>

            <!-- AKTIVITAS TERBARU -->

            <div class="bg-white rounded-xl p-6 shadow-sm">

                <div class="flex items-center gap-2 mb-2">
                    <span class="material-symbols-outlined text-stone-500">history_edu</span>
                    <h2 class="font-serif text-2xl">Aktivitas Terbaru</h2>
                </div>

                <p class="text-xs text-stone-500 mb-6">
                    Riwayat unggahan karya terbaru di LUMORA
                </p>

                <div class="space-y-4">

                    <?php if ($resultAktivitas && mysqli_num_rows($resultAktivitas) > 0): ?>

                        <?php while ($aktivitas = mysqli_fetch_assoc($resultAktivitas)): ?>

                            <?php
                            $status = $aktivitas["status_moderasi"];

                            $warnaStatus = "bg-stone-100 text-stone-700";

                            if ($status === "approved") {
                                $warnaStatus = "bg-emerald-100 text-emerald-800";
                            } elseif ($status === "pending") {
                                $warnaStatus = "bg-amber-100 text-amber-800";
                            } elseif ($status === "rejected") {
                                $warnaStatus = "bg-red-100 text-red-800";
                            }
                            ?>

                            <div class="p-4 rounded-xl bg-stone-50">

                                <div class="flex items-start justify-between gap-3">

                                    <div class="min-w-0">

                                        <p class="text-sm font-semibold truncate">
                                            <?= htmlspecialchars($aktivitas["judul"], ENT_QUOTES, "UTF-8"); ?>
                                        </p>

                                        <p class="text-xs text-stone-500 mt-1">
                                            Diunggah oleh
                                            <?= htmlspecialchars($aktivitas["nama_artist"] ?? "-", ENT_QUOTES, "UTF-8"); ?>
                                        </p>

                                    </div>

                                    <span class="shrink-0 px-2 py-1 rounded-full text-[10px] <?= $warnaStatus; ?>">
                                        <?= htmlspecialchars(statusLabel($status), ENT_QUOTES, "UTF-8"); ?>
                                    </span>

                                </div>

                                <p class="text-[10px] text-stone-400 mt-3">
                                    <?= htmlspecialchars(waktuIndonesia($aktivitas["tanggal_upload"]), ENT_QUOTES, "UTF-8"); ?>
                                </p>

                            </div>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <p class="text-sm text-stone-500 text-center py-10">
                            Belum ada aktivitas unggahan karya.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    </main>
</div>

<script src="assets/js/dashboard_admin.js"></script>

</body>
</html>
