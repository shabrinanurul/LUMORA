
<?php
session_start();

require_once __DIR__ . "/koneksi.php";

// =====================================
// CEK AKSES ADMIN
// =====================================

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.html");
    exit;
}

// Ambil data admin
$id_admin = (int) $_SESSION["id_user"];

$stmtAdmin = mysqli_prepare(
    $conn,
    "SELECT nama FROM users
     WHERE id_user = ? AND role = 'admin' AND status_akun = 'aktif'"
);

mysqli_stmt_bind_param($stmtAdmin, "i", $id_admin);
mysqli_stmt_execute($stmtAdmin);

$resultAdmin = mysqli_stmt_get_result($stmtAdmin);
$admin = mysqli_fetch_assoc($resultAdmin);

mysqli_stmt_close($stmtAdmin);

if (!$admin) {
    session_destroy();
    header("Location: login.html");
    exit;
}

// =====================================
// STATUS MODERASI
// =====================================

$statusAktif = $_GET["status"] ?? "pending";

$statusValid = ["pending", "approved", "rejected"];

if (!in_array($statusAktif, $statusValid, true)) {
    $statusAktif = "pending";
}

// =====================================
// HITUNG JUMLAH KARYA
// =====================================

function hitungKarya($conn, $status)
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM karya_seni
         WHERE status_moderasi = ?
         AND deleted_at IS NULL"
    );

    mysqli_stmt_bind_param($stmt, "s", $status);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return (int) ($data["total"] ?? 0);
}

$totalPending = hitungKarya($conn, "pending");
$totalApproved = hitungKarya($conn, "approved");
$totalRejected = hitungKarya($conn, "rejected");

// =====================================
// AMBIL DAFTAR KARYA
// =====================================

$stmtKarya = mysqli_prepare(
    $conn,
    "SELECT
        k.id_karya,
        k.judul,
        k.deskripsi,
        k.gambar,
        k.status_moderasi,
        k.tanggal_upload,
        u.nama AS nama_seniman,
        c.nama_kategori
    FROM karya_seni k
    LEFT JOIN users u ON k.id_user = u.id_user
    LEFT JOIN kategori c ON k.id_kategori = c.id_kategori
    WHERE k.status_moderasi = ?
    AND k.deleted_at IS NULL
    ORDER BY k.tanggal_upload DESC"
);

mysqli_stmt_bind_param($stmtKarya, "s", $statusAktif);
mysqli_stmt_execute($stmtKarya);

$resultKarya = mysqli_stmt_get_result($stmtKarya);

$daftarKarya = [];

while ($row = mysqli_fetch_assoc($resultKarya)) {
    $daftarKarya[] = $row;
}

mysqli_stmt_close($stmtKarya);

// =====================================
// TENTUKAN KARYA YANG DITAMPILKAN
// =====================================

$idTerpilih = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

$karyaAktif = null;

if ($idTerpilih > 0) {
    foreach ($daftarKarya as $karya) {
        if ((int) $karya["id_karya"] === $idTerpilih) {
            $karyaAktif = $karya;
            break;
        }
    }
}

if (!$karyaAktif && !empty($daftarKarya)) {
    $karyaAktif = $daftarKarya[0];
}

// =====================================
// FUNGSI BANTU
// =====================================

function e($value)
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

function pathGambar($gambar)
{
    $gambar = trim((string) $gambar);

    if ($gambar === "") {
        return "";
    }

    // Jika sudah berupa URL
    if (preg_match("/^https?:\/\//i", $gambar)) {
        return $gambar;
    }

    // Jika sudah memiliki path folder
    if (
        strpos($gambar, "assets/") === 0 ||
        strpos($gambar, "uploads/") === 0
    ) {
        return $gambar;
    }

    // Jika database hanya menyimpan nama file
    return "assets/images/karya/" . $gambar;
}

function tanggalIndonesia($tanggal)
{
    if (empty($tanggal)) {
        return "-";
    }

    $timestamp = strtotime($tanggal);

    if (!$timestamp) {
        return "-";
    }

    return date("d-m-Y H:i", $timestamp);
}

function inisialNama($nama)
{
    $nama = trim((string) $nama);

    return $nama !== "" ? strtoupper(substr($nama, 0, 1)) : "S";
}

// Token keamanan form
if (empty($_SESSION["csrf_moderasi"])) {
    $_SESSION["csrf_moderasi"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_moderasi"];

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Moderasi Seni | LUMORA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="assets/css/moderasi_seni.css">
    <link rel="stylesheet" href="assets/css/admin_sidebar.css">
</head>

<body class="bg-background text-on-surface">

<!-- =====================================
     SIDEBAR
===================================== -->

<aside class="sidebar">
    <div>
        <div class="sidebar-brand">
            <a href="beranda.html">
                <span class="brand-name">LUMORA</span>
                <span class="brand-subtitle">Galeri Seni • Workspace</span>
            </a>

            <div class="admin-profile">
                <div class="profile-icon">
                    <span class="material-symbols-outlined">person</span>
                </div>

                <div class="profile-info">
                    <strong><?= e($admin["nama"]) ?></strong>
                    <span>Admin Kurasi</span>
                </div>

                <span class="admin-badge">Admin</span>
            </div>
        </div>

        <div class="sidebar-navigation">
            <p class="navigation-title">Navigasi Kuratorial</p>

            <nav>
                <a href="dashboard_admin.php" class="sidebar-link">
                    <span class="material-symbols-outlined">grid_view</span>
                    <span>Ringkasan</span>
                </a>

                <a href="moderasi_seni.php" class="sidebar-link active" aria-current="page">
                    <span class="material-symbols-outlined">verified</span>
                    <span>Moderasi Seni</span>
                </a>

                <a href="manajemen_data.php" class="sidebar-link">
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

        <a href="logout.php" class="logout-link">
            <span class="material-symbols-outlined">logout</span>
            Keluar ke Galeri Publik
        </a>
    </div>
</aside>

<!-- =====================================
     MAIN CONTENT
===================================== -->

<div class="main-wrapper">

    <header class="top-header">
        <div class="header-breadcrumb">
            <span>Portal</span>
            <span>/</span>
            <strong>Workspace Internal</strong>
        </div>

        <div class="header-actions">
            <a href="dashboard_admin.php" class="header-profile">
                <span class="material-symbols-outlined">person</span>
            </a>
        </div>
    </header>

    <main class="main-content">

        <!-- PAGE TITLE -->

        <section class="page-heading">
            <div>
                <div class="eyebrow">
                    <span class="heading-dot"></span>
                    Dewan Kurasi • Evaluasi Berkas
                </div>

                <h1>Moderasi Karya Seni Masuk</h1>

                <p>
                    Periksa dan evaluasi karya seniman sebelum dipublikasikan
                    ke katalog galeri publik Lumora.
                </p>
            </div>

            <div class="protocol-badge">
                <span class="material-symbols-outlined">verified_user</span>
                Protokol Kurasi Aktif
            </div>
        </section>

        <!-- STATUS TABS -->

        <section class="moderation-tabs">

            <a href="moderasi_seni.php?status=pending"
               class="moderation-tab <?= $statusAktif === "pending" ? "active" : "" ?>">
                <span class="material-symbols-outlined">pending_actions</span>
                Menunggu Persetujuan
                <span class="tab-count"><?= $totalPending ?></span>
            </a>

            <a href="moderasi_seni.php?status=approved"
               class="moderation-tab <?= $statusAktif === "approved" ? "active" : "" ?>">
                <span class="material-symbols-outlined">check_circle</span>
                Telah Disetujui
                <span class="tab-count"><?= $totalApproved ?></span>
            </a>

            <a href="moderasi_seni.php?status=rejected"
               class="moderation-tab <?= $statusAktif === "rejected" ? "active" : "" ?>">
                <span class="material-symbols-outlined">cancel</span>
                Ditolak
                <span class="tab-count"><?= $totalRejected ?></span>
            </a>

        </section>

        <?php if (isset($_GET["pesan"])): ?>
            <div class="notification-message">
                <?php if ($_GET["pesan"] === "berhasil"): ?>
                    Keputusan moderasi berhasil disimpan.
                <?php elseif ($_GET["pesan"] === "gagal"): ?>
                    Karya gagal diproses. Silakan coba kembali.
                <?php elseif ($_GET["pesan"] === "tidak_valid"): ?>
                    Permintaan moderasi tidak valid.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($karyaAktif): ?>

            <div class="moderation-workspace">

                <!-- LEFT COLUMN -->

                <section class="artwork-column">

                    <div class="panel artwork-panel">

                        <div class="panel-heading">
                            <span>Tampilan Utama Karya</span>

                            <span class="artwork-id">
                                ID: <?= (int) $karyaAktif["id_karya"] ?>
                            </span>
                        </div>

                        <div class="artwork-preview" id="artworkPreview">

                            <?php if (!empty($karyaAktif["gambar"])): ?>

                                <img
                                    src="<?= e(pathGambar($karyaAktif["gambar"])) ?>"
                                    alt="<?= e($karyaAktif["judul"]) ?>"
                                    id="artworkImage"
                                >

                            <?php else: ?>

                                <div class="image-placeholder">
                                    <span class="material-symbols-outlined">image</span>
                                    <p>Gambar karya belum tersedia</p>
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="image-tools">
                            <button type="button" id="zoomBtn">
                                <span class="material-symbols-outlined">zoom_in</span>
                                Perbesar
                            </button>

                            <button type="button" id="fullscreenBtn">
                                <span class="material-symbols-outlined">fullscreen</span>
                                Layar Penuh
                            </button>
                        </div>

                        <div class="artwork-description">
                            <span class="section-label">Deskripsi Karya</span>

                            <h2><?= e($karyaAktif["judul"]) ?></h2>

                            <p>
                                <?= nl2br(e($karyaAktif["deskripsi"] ?: "Belum ada deskripsi karya.")) ?>
                            </p>
                        </div>

                        <div class="artist-card">
                            <div class="artist-avatar">
                                <?= e(inisialNama($karyaAktif["nama_seniman"])) ?>
                            </div>

                            <div class="artist-information">
                                <strong>
                                    <?= e($karyaAktif["nama_seniman"] ?: "Seniman tidak diketahui") ?>
                                </strong>
                                <span>Seniman LUMORA</span>
                            </div>
                        </div>

                    </div>

                </section>

                <!-- RIGHT COLUMN -->

                <section class="decision-column">

                    <div class="panel metadata-panel">

                        <div class="panel-heading">
                            <span>Spesifikasi Registrasi Karya</span>
                            <span class="metadata-badge">
                                <?= e($karyaAktif["nama_kategori"] ?: "Tanpa kategori") ?>
                            </span>
                        </div>

                        <div class="metadata-list">

                            <div class="metadata-row">
                                <span>Judul Resmi</span>
                                <strong><?= e($karyaAktif["judul"]) ?></strong>
                            </div>

                            <div class="metadata-row">
                                <span>Kategori</span>
                                <strong><?= e($karyaAktif["nama_kategori"] ?: "-") ?></strong>
                            </div>

                            <div class="metadata-row">
                                <span>Nama Seniman</span>
                                <strong><?= e($karyaAktif["nama_seniman"] ?: "-") ?></strong>
                            </div>

                            <div class="metadata-row">
                                <span>Tanggal Unggah</span>
                                <strong><?= e(tanggalIndonesia($karyaAktif["tanggal_upload"])) ?></strong>
                            </div>

                            <div class="metadata-row">
                                <span>Status Moderasi</span>
                                <strong class="status-text">
                                    <?= e(ucfirst($karyaAktif["status_moderasi"])) ?>
                                </strong>
                            </div>

                            <div class="metadata-row">
                                <span>ID Karya</span>
                                <strong><?= (int) $karyaAktif["id_karya"] ?></strong>
                            </div>

                        </div>

                    </div>

                    <!-- DECISION PANEL -->

                    <div class="panel decision-panel">

                        <div class="decision-heading">
                            <span class="material-symbols-outlined">gavel</span>
                            <h2>Keputusan Dewan Kurator</h2>
                        </div>

                        <?php if ($statusAktif === "pending"): ?>

                            <p class="decision-description">
                                Periksa karya dengan teliti sebelum memberikan
                                keputusan moderasi.
                            </p>

                            <form action="proses_moderasi.php" method="POST"
                                  onsubmit="return confirm('Apakah kamu yakin ingin menyetujui karya ini?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e($csrfToken) ?>">

                                <input type="hidden" name="id_karya"
                                       value="<?= (int) $karyaAktif["id_karya"] ?>">

                                <input type="hidden" name="aksi" value="approved">

                                <button type="submit" class="approve-button">
                                    <span class="material-symbols-outlined">check_circle</span>
                                    Setujui Karya
                                </button>

                            </form>

                            <div class="decision-divider">
                                <span>atau tolak karya</span>
                            </div>

                            <form action="proses_moderasi.php" method="POST"
                                  onsubmit="return confirm('Apakah kamu yakin ingin menolak karya ini?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e($csrfToken) ?>">

                                <input type="hidden" name="id_karya"
                                       value="<?= (int) $karyaAktif["id_karya"] ?>">

                                <input type="hidden" name="aksi" value="rejected">

                                <button type="submit" class="reject-button">
                                    <span class="material-symbols-outlined">close</span>
                                    Tolak Karya
                                </button>

                            </form>

                            <p class="decision-note">
                                Karya yang disetujui akan ditampilkan di galeri publik.
                                Karya yang ditolak tidak akan ditampilkan.
                            </p>

                        <?php else: ?>

                            <div class="processed-message">
                                <span class="material-symbols-outlined">
                                    <?= $statusAktif === "approved" ? "check_circle" : "cancel" ?>
                                </span>

                                <strong>
                                    Karya ini sudah <?= $statusAktif === "approved" ? "disetujui" : "ditolak" ?>.
                                </strong>

                                <p>
                                    Keputusan moderasi sudah tersimpan di database.
                                </p>
                            </div>

                        <?php endif; ?>

                    </div>

                </section>

            </div>

            <!-- QUEUE -->

            <section class="queue-section" id="daftar-karya">

                <div class="queue-heading">
                    <div>
                        <h2>
                            <?= $statusAktif === "pending"
                                ? "Antrean Karya Menunggu"
                                : ($statusAktif === "approved"
                                    ? "Karya yang Disetujui"
                                    : "Karya yang Ditolak") ?>
                        </h2>

                        <p>Pilih karya untuk melihat detailnya.</p>
                    </div>
                </div>

                <div class="queue-grid" id="queueScrollContainer">

                    <?php foreach ($daftarKarya as $item): ?>

                        <a
                            href="moderasi_seni.php?status=<?= e($statusAktif) ?>&id=<?= (int) $item["id_karya"] ?>"
                            class="queue-card <?= (int) $item["id_karya"] === (int) $karyaAktif["id_karya"] ? "selected" : "" ?>"
                        >

                            <div class="queue-image">

                                <?php if (!empty($item["gambar"])): ?>
                                    <img
                                        src="<?= e(pathGambar($item["gambar"])) ?>"
                                        alt="<?= e($item["judul"]) ?>"
                                    >
                                <?php else: ?>
                                    <span class="material-symbols-outlined">image</span>
                                <?php endif; ?>

                            </div>

                            <div class="queue-information">
                                <span class="queue-category">
                                    <?= e($item["nama_kategori"] ?: "Tanpa kategori") ?>
                                </span>

                                <strong><?= e($item["judul"]) ?></strong>

                                <small>
                                    <?= e($item["nama_seniman"] ?: "Seniman") ?>
                                </small>
                            </div>

                        </a>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php else: ?>

            <div class="empty-state">
                <span class="material-symbols-outlined">
                    inventory_2
                </span>

                <h2>
                    <?= $statusAktif === "pending"
                        ? "Tidak Ada Karya Menunggu"
                        : "Belum Ada Karya pada Status Ini" ?>
                </h2>

                <p>
                    Daftar karya dengan status ini masih kosong.
                </p>

                <?php if ($statusAktif !== "pending"): ?>
                    <a href="moderasi_seni.php?status=pending">
                        Lihat Karya Menunggu
                    </a>
                <?php endif; ?>
            </div>

        <?php endif; ?>

    </main>

</div>

<script src="assets/js/moderasi_seni.js"></script>

</body>
</html>
