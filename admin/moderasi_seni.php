
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// =====================================
// CEK AKSES ADMIN
// =====================================

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.html");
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
    header("Location: ../auth/login.html");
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
        k.tahun_pembuatan,
        k.dimensi_fisik,
        k.catatan_kurator,
        k.gambar,
        k.status_moderasi,
        k.alasan_revisi,
        k.catatan_revisi,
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

$dimensiPiksel = "Tidak tersedia";
$rasioAspek = "Tidak tersedia";
$orientasiGambar = "";
$ukuranBerkas = "Tidak tersedia";
$formatBerkas = "Format tidak tersedia";

if ($karyaAktif && !empty($karyaAktif["gambar"])) {
    $gambarUrl = pathGambar($karyaAktif["gambar"]);

    if (!preg_match("/^https?:\/\//i", $gambarUrl)) {
        $gambarPath = realpath(
            __DIR__ . DIRECTORY_SEPARATOR .
            str_replace(["/", "\\"], DIRECTORY_SEPARATOR, $gambarUrl)
        );
        $direktoriProyek = realpath(__DIR__);

        if (
            $gambarPath !== false &&
            $direktoriProyek !== false &&
            strpos($gambarPath, $direktoriProyek . DIRECTORY_SEPARATOR) === 0 &&
            is_file($gambarPath) &&
            is_readable($gambarPath)
        ) {
            $infoGambar = getimagesize($gambarPath);

            if ($infoGambar !== false) {
                $lebarGambar = (int) $infoGambar[0];
                $tinggiGambar = (int) $infoGambar[1];
                $dimensiPiksel = $lebarGambar . " × " . $tinggiGambar;

                $pembagi = $tinggiGambar;
                $sisa = $lebarGambar;
                while ($pembagi !== 0) {
                    $nilaiSementara = $sisa % $pembagi;
                    $sisa = $pembagi;
                    $pembagi = $nilaiSementara;
                }

                if ($sisa > 0) {
                    $rasioAspek = (int) ($lebarGambar / $sisa) . ":" .
                        (int) ($tinggiGambar / $sisa);
                }

                if ($lebarGambar > $tinggiGambar) {
                    $orientasiGambar = "Landscape";
                } elseif ($lebarGambar < $tinggiGambar) {
                    $orientasiGambar = "Portrait";
                } else {
                    $orientasiGambar = "Square";
                }

                $formatBerdasarkanMime = [
                    "image/jpeg" => "JPG",
                    "image/png" => "PNG",
                    "image/tiff" => "TIFF",
                    "image/x-tiff" => "TIFF"
                ];
                $mimeGambar = $infoGambar["mime"] ?? "";
                $formatBerkas = $formatBerdasarkanMime[$mimeGambar] ??
                    strtoupper(pathinfo($gambarPath, PATHINFO_EXTENSION));
            }

            $ukuranBytes = filesize($gambarPath);
            if ($ukuranBytes !== false) {
                if ($ukuranBytes >= 1024 * 1024) {
                    $ukuranBerkas = number_format($ukuranBytes / (1024 * 1024), 1, ".", ",") . " MB";
                } elseif ($ukuranBytes >= 1024) {
                    $ukuranBerkas = number_format($ukuranBytes / 1024, 0, ".", ",") . " KB";
                } else {
                    $ukuranBerkas = $ukuranBytes . " B";
                }
            }
        }
    }
}

$statusHakCipta = "Menunggu Verifikasi";
$ikonStatusHakCipta = "pending_actions";
$hakCiptaTerverifikasi = false;

if ($karyaAktif && $karyaAktif["status_moderasi"] === "approved") {
    $statusHakCipta = "Terverifikasi";
    $ikonStatusHakCipta = "verified";
    $hakCiptaTerverifikasi = true;
} elseif ($karyaAktif && $karyaAktif["status_moderasi"] === "rejected") {
    $statusHakCipta = "Perlu Revisi";
    $ikonStatusHakCipta = "rate_review";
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
    <base href="../">

    <title>Moderasi Seni | LUMORA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="assets/css/moderasi_seni.css?v=20261208-3">
    <link rel="stylesheet" href="assets/css/admin_sidebar.css">
</head>

<body class="bg-background text-on-surface">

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
                    <strong><?= e($admin["nama"]) ?></strong>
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

                <a href="admin/moderasi_seni.php" class="sidebar-link active" aria-current="page">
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

<div class="main-wrapper">

    <header class="top-header">
        <div class="header-breadcrumb">
            <span>Portal</span>
            <span>/</span>
            <strong>Workspace Internal</strong>
        </div>

        <div class="header-actions">
            <a href="admin/dashboard_admin.php" class="header-profile">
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

            <a href="admin/moderasi_seni.php?status=pending"
               class="moderation-tab <?= $statusAktif === "pending" ? "active" : "" ?>">
                <span class="material-symbols-outlined">pending_actions</span>
                Menunggu Persetujuan
                <span class="tab-count"><?= $totalPending ?></span>
            </a>

            <a href="admin/moderasi_seni.php?status=approved"
               class="moderation-tab <?= $statusAktif === "approved" ? "active" : "" ?>">
                <span class="material-symbols-outlined">check_circle</span>
                Telah Disetujui
                <span class="tab-count"><?= $totalApproved ?></span>
            </a>

            <a href="admin/moderasi_seni.php?status=rejected"
               class="moderation-tab <?= $statusAktif === "rejected" ? "active" : "" ?>">
                <span class="material-symbols-outlined">rate_review</span>
                Perlu Revisi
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

                        <div class="image-metadata-grid" role="group" aria-label="Informasi digital karya">
                            <div class="image-metadata-card">
                                <span class="image-metadata-label">Dimensi Piksel</span>
                                <strong class="image-metadata-value"><?= e($dimensiPiksel) ?></strong>
                                <?php if ($dimensiPiksel !== "Tidak tersedia"): ?>
                                    <span class="image-metadata-note">px</span>
                                <?php endif; ?>
                            </div>

                            <div class="image-metadata-card">
                                <span class="image-metadata-label">Rasio Aspek</span>
                                <strong class="image-metadata-value"><?= e($rasioAspek) ?></strong>
                                <?php if ($orientasiGambar !== ""): ?>
                                    <span class="image-metadata-note"><?= e($orientasiGambar) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="image-metadata-card">
                                <span class="image-metadata-label">Ukuran Berkas</span>
                                <strong class="image-metadata-value"><?= e($ukuranBerkas) ?></strong>
                                <?php if ($formatBerkas !== "Format tidak tersedia"): ?>
                                    <span class="image-metadata-note">(<?= e($formatBerkas) ?>)</span>
                                <?php endif; ?>
                            </div>

                            <div class="image-metadata-card">
                                <span class="image-metadata-label">Hak Cipta Digital</span>
                                <strong class="image-copyright-status <?= $hakCiptaTerverifikasi ? "verified" : "" ?>">
                                    <span class="material-symbols-outlined"><?= e($ikonStatusHakCipta) ?></span>
                                    <?= e($statusHakCipta) ?>
                                </strong>
                            </div>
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
                                <span>Dimensi Fisik</span>
                                <strong><?= e($karyaAktif["dimensi_fisik"] ?: "-") ?></strong>
                            </div>

                            <div class="metadata-row">
                                <span>Tahun Pembuatan</span>
                                <strong><?= e($karyaAktif["tahun_pembuatan"] ?: "-") ?></strong>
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
                                Persetujuan akan mempublikasikan karya ini ke galeri publik Lumora.
                            </p>

                            <form action="admin/proses_moderasi.php" method="POST"
                                  class="approval-form"
                                  onsubmit="return confirm('Apakah kamu yakin ingin menyetujui karya ini?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e($csrfToken) ?>">

                                <input type="hidden" name="id_karya"
                                       value="<?= (int) $karyaAktif["id_karya"] ?>">

                                <input type="hidden" name="aksi" value="approved">

                                <label for="catatanKurator">Catatan Kurator untuk Pratinjau Publik</label>
                                <textarea id="catatanKurator" name="catatan_kurator"
                                          rows="3" maxlength="500"
                                          placeholder="Tuliskan catatan kuratorial singkat untuk pratinjau publik."
                                          required><?= e($karyaAktif["catatan_kurator"] ?? "") ?></textarea>

                                <button type="submit" class="approve-button">
                                    <span class="material-symbols-outlined">check_circle</span>
                                    Setujui Karya (Publish ke Galeri Publik)
                                </button>

                            </form>

                            <div class="decision-divider">
                                <span>atau minta koreksi</span>
                            </div>

                            <button type="button" class="reject-button"
                                    id="toggleRevisionForm"
                                    aria-expanded="false"
                                    aria-controls="revisionForm">
                                <span class="material-symbols-outlined">close</span>
                                Tolak / Perlu Revisi Karya
                            </button>

                            <form action="admin/proses_moderasi.php" method="POST"
                                  class="revision-form" id="revisionForm" hidden
                                  onsubmit="return confirm('Kirim evaluasi revisi untuk karya ini?');">
                                <input type="hidden" name="csrf_token"
                                       value="<?= e($csrfToken) ?>">

                                <input type="hidden" name="id_karya"
                                       value="<?= (int) $karyaAktif["id_karya"] ?>">

                                <input type="hidden" name="aksi" value="rejected">

                                <label for="alasanRevisi">Alasan Kuratorial Standar</label>
                                <select id="alasanRevisi" name="alasan_revisi" required>
                                    <option value="">-- Pilih Alasan Pokok Evaluasi --</option>
                                    <option value="Kualitas dokumentasi visual">Kualitas dokumentasi visual</option>
                                    <option value="Kelengkapan informasi karya">Kelengkapan informasi karya</option>
                                    <option value="Orisinalitas dan hak cipta">Orisinalitas dan hak cipta</option>
                                    <option value="Kedalaman konsep dan catatan kuratorial">Kedalaman konsep dan catatan kuratorial</option>
                                    <option value="Kesesuaian kategori dan data teknis">Kesesuaian kategori dan data teknis</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>

                                <label for="catatanRevisi">Catatan Terperinci untuk Seniman</label>
                                <textarea id="catatanRevisi" name="catatan_revisi"
                                          rows="4" maxlength="2000"
                                          placeholder="Tuliskan masukan spesifik agar seniman memahami perbaikan yang diperlukan."
                                          required></textarea>

                                <button type="submit" class="submit-revision-button">
                                    Kirim Evaluasi Penolakan
                                </button>
                            </form>

                            <p class="decision-note">
                                Karya yang perlu revisi tidak akan ditampilkan di galeri publik.
                            </p>

                        <?php else: ?>

                            <div class="processed-message">
                                <span class="material-symbols-outlined">
                                    <?= $statusAktif === "approved" ? "check_circle" : "rate_review" ?>
                                </span>

                                <strong>
                                    <?= $statusAktif === "approved"
                                        ? "Karya ini sudah disetujui."
                                        : "Evaluasi revisi sudah dikirim kepada seniman." ?>
                                </strong>

                                <p>
                                    <?= $statusAktif === "approved"
                                        ? "Karya ini telah dipublikasikan di galeri."
                                        : "Seniman dapat memperbaiki karya berdasarkan catatan kuratorial." ?>
                                </p>

                                <?php if ($statusAktif === "approved" && !empty($karyaAktif["catatan_kurator"])): ?>
                                    <div class="saved-curator-note">
                                        <strong>Catatan Kurator untuk pratinjau</strong>
                                        <p><?= nl2br(e($karyaAktif["catatan_kurator"])) ?></p>
                                    </div>
                                <?php endif; ?>

                                <?php if ($statusAktif === "rejected" && !empty($karyaAktif["alasan_revisi"])): ?>
                                    <div class="saved-revision-feedback">
                                        <strong><?= e($karyaAktif["alasan_revisi"]) ?></strong>
                                        <p><?= nl2br(e($karyaAktif["catatan_revisi"])) ?></p>
                                    </div>
                                <?php endif; ?>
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
                                    : "Karya yang Perlu Revisi") ?>
                        </h2>

                        <p>Pilih karya untuk melihat detailnya.</p>
                    </div>
                </div>

                <div class="queue-grid" id="queueScrollContainer">

                    <?php foreach ($daftarKarya as $item): ?>

                        <a
                            href="admin/moderasi_seni.php?status=<?= e($statusAktif) ?>&id=<?= (int) $item["id_karya"] ?>"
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
                    <a href="admin/moderasi_seni.php?status=pending">
                        Lihat Karya Menunggu
                    </a>
                <?php endif; ?>
            </div>

        <?php endif; ?>

    </main>

</div>

<script src="assets/js/moderasi_seni.js?v=20261208-2"></script>

</body>
</html>
