
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// =====================================
// CEK LOGIN
// =====================================

if (!isset($_SESSION['id_user'])) {
    header("Location: ../auth/login.html");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

if (empty($_SESSION["csrf_artist"])) {
    $_SESSION["csrf_artist"] = bin2hex(random_bytes(32));
}

// =====================================
// AMBIL DATA ARTIST
// =====================================

$queryUser = mysqli_prepare(
    $conn,
    "SELECT id_user, nama, email, role, status_akun, foto_profil
     FROM users
     WHERE id_user = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($queryUser, "i", $id_user);
mysqli_stmt_execute($queryUser);

$resultUser = mysqli_stmt_get_result($queryUser);
$artist = mysqli_fetch_assoc($resultUser);

if (!$artist || $artist['role'] !== 'artist' || $artist['status_akun'] !== 'aktif') {
    header("Location: ../auth/login.html");
    exit;
}

$pesanAksi = "";

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["aksi"] ?? "") === "hapus_karya"
) {
    $idKaryaHapus = filter_input(INPUT_POST, "id_karya", FILTER_VALIDATE_INT);
    $token = $_POST["csrf_token"] ?? "";

    if (
        !$idKaryaHapus ||
        empty($_SESSION["csrf_artist"]) ||
        !hash_equals($_SESSION["csrf_artist"], $token)
    ) {
        $pesanAksi = "Permintaan hapus tidak valid. Silakan coba lagi.";
    } else {
        $stmtHapus = mysqli_prepare(
            $conn,
            "UPDATE karya_seni
             SET deleted_at = NOW()
             WHERE id_karya = ?
             AND id_user = ?
             AND deleted_at IS NULL"
        );

        mysqli_stmt_bind_param($stmtHapus, "ii", $idKaryaHapus, $id_user);

        if (mysqli_stmt_execute($stmtHapus) && mysqli_stmt_affected_rows($stmtHapus) > 0) {
            mysqli_stmt_close($stmtHapus);
            header("Location: dashboard_artist.php?pesan=karya_dihapus");
            exit;
        }

        mysqli_stmt_close($stmtHapus);
        $pesanAksi = "Karya gagal dihapus atau tidak ditemukan.";
    }
}

if (($_GET["pesan"] ?? "") === "karya_dihapus") {
    $pesanAksi = "Karya berhasil dihapus.";
} elseif (($_GET["pesan"] ?? "") === "karya_diperbarui") {
    $pesanAksi = "Perubahan karya berhasil disimpan.";
}

$namaArtist = htmlspecialchars($artist['nama']);
$emailArtist = htmlspecialchars($artist['email']);
$idArtist = htmlspecialchars($artist['id_user']);

// =====================================
// AMBIL FOTO PROFIL
// =====================================

$fotoProfil = $artist['foto_profil'] ?? '';

if ($fotoProfil !== '') {
    $fotoProfil = htmlspecialchars($fotoProfil);
}

// =====================================
// AMBIL STATISTIK KARYA
// =====================================

$queryStatistik = mysqli_prepare(
    $conn,
    "SELECT
        COUNT(*) AS total_karya,
        SUM(status_moderasi = 'approved') AS total_approved,
        SUM(status_moderasi = 'pending') AS total_pending,
        SUM(status_moderasi = 'rejected') AS total_rejected,
        SUM(status_moderasi = 'draft') AS total_draft
     FROM karya_seni
     WHERE id_user = ?
     AND deleted_at IS NULL"
);

mysqli_stmt_bind_param($queryStatistik, "i", $id_user);
mysqli_stmt_execute($queryStatistik);

$resultStatistik = mysqli_stmt_get_result($queryStatistik);
$statistik = mysqli_fetch_assoc($resultStatistik);

$totalKarya = (int) ($statistik['total_karya'] ?? 0);
$totalApproved = (int) ($statistik['total_approved'] ?? 0);
$totalPending = (int) ($statistik['total_pending'] ?? 0);
$totalRejected = (int) ($statistik['total_rejected'] ?? 0);
$totalDraft = (int) ($statistik['total_draft'] ?? 0);

// =====================================
// AMBIL DAFTAR KARYA ARTIST
// =====================================

$queryKarya = mysqli_prepare(
    $conn,
    "SELECT
        ks.id_karya,
        ks.judul,
        ks.gambar,
        ks.tahun_pembuatan,
        ks.status_moderasi,
        ks.alasan_revisi,
        ks.catatan_revisi,
        ks.tanggal_upload,
        k.nama_kategori
     FROM karya_seni ks
     LEFT JOIN kategori k
        ON ks.id_kategori = k.id_kategori
     WHERE ks.id_user = ?
     AND ks.deleted_at IS NULL
     ORDER BY ks.tanggal_upload DESC"
);

mysqli_stmt_bind_param($queryKarya, "i", $id_user);
mysqli_stmt_execute($queryKarya);

$resultKarya = mysqli_stmt_get_result($queryKarya);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="../">

    <title>Dashboard Artist | LUMORA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="assets/css/dashboard_artist.css?v=20261208-2">
    <link rel="stylesheet" href="assets/css/admin_sidebar.css">
</head>

<body>

<!-- SIDEBAR -->
<?php
$artistSidebarName = $artist["nama"];
$artistSidebarPhoto = $artist["foto_profil"] ?? "";
$artistSidebarActive = "dashboard";
require __DIR__ . "/../partials/artist_sidebar.php";
?>


<!-- MAIN CONTENT -->
<div class="main-content">

    <!-- TOPBAR -->
    <header class="topbar">

        <div class="breadcrumb">
            <span>PORTAL</span>
            <span>/</span>
            <strong>ARTIST WORKSPACE</strong>
        </div>

        <div class="topbar-actions">

            <button type="button" class="notification-button">
                <span class="material-symbols-outlined">notifications</span>
                <span class="notification-dot"></span>
            </button>

            <a href="artist/tambah_karya.php" class="upload-button">
                <span class="material-symbols-outlined">add</span>
                Unggah Karya
            </a>

            <a href="artist/profil.php" class="topbar-avatar">
                <span class="material-symbols-outlined">person</span>
            </a>

        </div>

    </header>


    <!-- DASHBOARD -->
    <main class="dashboard-main">

        <!-- PROFILE HERO -->
        <section class="profile-hero">

            <div class="profile-info">

                <div class="profile-avatar">
                    <?php if ($fotoProfil !== ''): ?>
                        <img src="<?= $fotoProfil ?>" alt="Foto profil artist">
                    <?php else: ?>
                        <span class="material-symbols-outlined">person</span>
                    <?php endif; ?>
                </div>

                <div class="profile-details">

                    <div class="profile-label">
                        <span>RUANG KERJA SENIMAN</span>
                        <span class="label-dot"></span>
                        <span class="artist-label">ARTIST LUMORA</span>
                    </div>

                    <h1>Selamat Datang, <?= $namaArtist ?></h1>

                    <p class="artist-description">
                        <span class="material-symbols-outlined">palette</span>
                        Seniman LUMORA
                    </p>

                    <div class="artist-meta">
                        <span>ID Seniman: <strong><?= $idArtist ?></strong></span>
                        <span><strong>Artist Workspace</strong></span>
                    </div>

                </div>

            </div>

            <div class="profile-buttons">

                <a href="artist/profil.php" class="edit-profile-button">
                    <span class="material-symbols-outlined">edit</span>
                    Edit Profil
                </a>

                <a href="galeri.html" class="public-gallery-button">
                    <span class="material-symbols-outlined">open_in_new</span>
                    Lihat Galeri Publik
                </a>

            </div>

        </section>


        <!-- STATISTIK -->
        <section class="statistics-grid">

            <div class="stat-card">
                <div class="stat-top">
                    <div>
                        <p>TOTAL KARYA</p>
                        <h2><?= $totalKarya ?></h2>
                    </div>

                    <div class="stat-icon">
                        <span class="material-symbols-outlined">collections_bookmark</span>
                    </div>
                </div>

                <div class="stat-footer">
                    Seluruh karya milikmu
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <div>
                        <p>APPROVED</p>
                        <h2><?= $totalApproved ?></h2>
                    </div>

                    <div class="stat-icon approved-icon">
                        <span class="material-symbols-outlined">verified</span>
                    </div>
                </div>

                <div class="stat-footer">
                    Karya tampil di galeri
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <div>
                        <p>PENDING</p>
                        <h2><?= $totalPending ?></h2>
                    </div>

                    <div class="stat-icon pending-icon">
                        <span class="material-symbols-outlined">hourglass_top</span>
                    </div>
                </div>

                <div class="stat-footer">
                    Menunggu moderasi
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <div>
                    <p>REVISI</p>
                        <h2><?= $totalRejected ?></h2>
                    </div>

                    <div class="stat-icon rejected-icon">
                        <span class="material-symbols-outlined">error_outline</span>
                    </div>
                </div>

                <div class="stat-footer">
                    Karya perlu diperbaiki
                </div>
            </div>

        </section>


        <!-- WORKSPACE -->
        <div class="workspace-grid">

            <!-- KOLOM KIRI -->
            <section class="collection-section">

                <div class="search-filter-card">

                    <div class="search-row">

                        <div class="search-box">
                            <span class="material-symbols-outlined">search</span>

                            <input
                                type="text"
                                id="artworkSearch"
                                placeholder="Cari judul karya..."
                            >
                        </div>

                    </div>

                    <div class="filter-tabs">

                        <button class="filter-tab active" data-filter="all">Semua</button>
                        <button class="filter-tab" data-filter="pending">Pending</button>
                        <button class="filter-tab" data-filter="approved">Approved</button>
                        <button class="filter-tab" data-filter="rejected">Revisi</button>
                        <button class="filter-tab" data-filter="draft">Draft</button>

                    </div>

                </div>


                <!-- JUDUL KOLEKSI -->
                <div class="collection-heading">

                    <div>
                        <p>INVENTARIS • STUDIO</p>
                        <h2>Koleksi Karyaku</h2>
                    </div>

                    <a href="artist/tambah_karya.php">Kelola Karya</a>

                </div>

                <?php if ($pesanAksi !== ""): ?>
                    <div class="artwork-action-message" role="status">
                        <?= htmlspecialchars($pesanAksi, ENT_QUOTES, "UTF-8") ?>
                    </div>
                <?php endif; ?>

                <!-- DAFTAR KARYA DARI DATABASE -->

                <?php if (mysqli_num_rows($resultKarya) > 0): ?>

                    <?php while ($karya = mysqli_fetch_assoc($resultKarya)): ?>

                        <?php
                            $idKarya = (int) $karya['id_karya'];
                            $judulKarya = htmlspecialchars($karya['judul']);
                            $kategoriKarya = htmlspecialchars($karya['nama_kategori'] ?? 'Tanpa Kategori');
                            $tahunKarya = htmlspecialchars($karya['tahun_pembuatan'] ?? '-');
                            $status = $karya['status_moderasi'];

                            $statusClass = htmlspecialchars($status);
                            $statusLabel = strtoupper(htmlspecialchars(
                                $status === "rejected" ? "Perlu Revisi" : $status
                            ));

                            $gambar = $karya['gambar'] ?? '';
                            $gambar = htmlspecialchars($gambar);
                        ?>

                        <div class="artwork-item" data-status="<?= $statusClass ?>">

                            <div class="artwork-main">

                                <div class="artwork-image">

                                    <?php if ($gambar !== ''): ?>
                                        <img src="<?= $gambar ?>" alt="<?= $judulKarya ?>">
                                    <?php else: ?>
                                        <span class="material-symbols-outlined">image</span>
                                    <?php endif; ?>

                                </div>

                                <div class="artwork-info">

                                    <span class="status-badge <?= $statusClass ?>">
                                        <?= $statusLabel ?>
                                    </span>

                                    <p>KOLEKSI KARYA SENIMAN</p>

                                    <h3><?= $judulKarya ?></h3>

                                    <span class="artwork-metadata">
                                        <?= $kategoriKarya ?> • <?= $tahunKarya ?>
                                    </span>

                                    <?php if ($status === "rejected" && (!empty($karya["alasan_revisi"]) || !empty($karya["catatan_revisi"]))): ?>
                                        <div class="revision-feedback">
                                            <?php if (!empty($karya["alasan_revisi"])): ?>
                                                <strong>Alasan Revisi: <?= htmlspecialchars($karya["alasan_revisi"], ENT_QUOTES, "UTF-8") ?></strong>
                                            <?php endif; ?>
                                            <?php if (!empty($karya["catatan_revisi"])): ?>
                                                <p><?= nl2br(htmlspecialchars($karya["catatan_revisi"], ENT_QUOTES, "UTF-8")) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                </div>

                            </div>

                            <div class="artwork-actions">

                                <?php if ($status === 'approved'): ?>
                                    <a href="detail_karya.php?id=<?= $idKarya ?>">Lihat</a>
                                <?php endif; ?>

                                <a class="edit-artwork-action" href="artist/tambah_karya.php?edit=<?= $idKarya ?>">
                                    Edit
                                </a>

                                <form method="POST" action="artist/dashboard_artist.php" class="delete-artwork-form"
                                      onsubmit="return confirm('Yakin ingin menghapus karya ini?');">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($_SESSION["csrf_artist"], ENT_QUOTES, "UTF-8") ?>">
                                    <input type="hidden" name="id_karya" value="<?= $idKarya ?>">
                                    <input type="hidden" name="aksi" value="hapus_karya">
                                    <button type="submit" class="delete-artwork-action"
                                            aria-label="Hapus karya: <?= $judulKarya ?>"
                                            title="Hapus karya">
                                        <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                    </button>
                                </form>

                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty-state" id="noArtwork">

                        <span class="material-symbols-outlined">images</span>

                        <h3>Belum Ada Karya</h3>

                        <p>Mulai unggah karya pertamamu ke galeri LUMORA.</p>

                        <a href="artist/tambah_karya.php" class="add-artwork-button">
                            Tambah Karya
                        </a>

                    </div>

                <?php endif; ?>


                <!-- EMPTY STATE PENCARIAN -->
                <div id="emptyState" class="empty-state">

                    <span class="material-symbols-outlined">images</span>

                    <h3>Karya Tidak Ditemukan</h3>

                    <p>Belum ada karya yang sesuai dengan pencarianmu.</p>

                </div>

            </section>


            <!-- KOLOM KANAN -->
            <aside class="right-sidebar">

                <!-- NOTIFIKASI -->
                <div class="information-card">

                    <div class="information-heading">
                        <span class="material-symbols-outlined">notifications_active</span>
                        <h3>Notifikasi Kuratorial</h3>
                    </div>

                    <p class="information-description">
                        Informasi mengenai proses peninjauan dan status karya senimu.
                    </p>

                    <div class="notification-item">
                        <strong class="pending-text">
                            <span></span>
                            Menunggu Moderasi
                        </strong>
                        <p>
                            <?= $totalPending ?> karya sedang menunggu proses peninjauan.
                        </p>
                    </div>

                    <div class="notification-item">
                        <strong class="approved-text">
                            <span></span>
                            Karya Disetujui
                        </strong>
                        <p>
                            <?= $totalApproved ?> karya telah disetujui dan dapat ditampilkan pada galeri publik.
                        </p>
                    </div>

                    <div class="notification-item">
                        <strong class="rejected-text">
                            <span></span>
                            Perlu Revisi
                        </strong>
                        <p>
                            <?= $totalRejected ?> karya memerlukan revisi. Buka karya untuk membaca catatan kurator.
                        </p>
                    </div>

                </div>


                <!-- PANDUAN -->
                <div class="information-card">

                    <div class="information-heading">
                        <span class="material-symbols-outlined">menu_book</span>
                        <h3>Panduan Kuratorial Lumora</h3>
                    </div>

                    <p class="information-description">
                        Sebelum mengunggah karya fisik baru, pastikan karya memenuhi standar dokumentasi galeri:
                    </p>

                    <ul class="guideline-list">

                        <li>
                            <span class="material-symbols-outlined">check_circle</span>
                            Foto resolusi minimal 3000 × 2000 px tanpa kompresi berlebih.
                        </li>

                        <li>
                            <span class="material-symbols-outlined">check_circle</span>
                            Sertakan 1 foto full frame karya, 2 foto detail tekstur, dan 1 foto skala interior.
                        </li>

                        <li>
                            <span class="material-symbols-outlined">check_circle</span>
                            Siapkan Surat Pernyataan Keaslian (Certificate of Authenticity).
                        </li>

                    </ul>

                    <div class="guideline-footer">
                        <span>Format diterima: JPG, TIFF, PNG</span>
                        <a href="panduan_kurasi.html?unduh=pdf" class="guideline-download">
                            Unduh PDF Panduan
                        </a>
                    </div>

                </div>


                <!-- STUDIO WIDGET -->
                <div class="studio-card">

                    <span class="material-symbols-outlined studio-decoration">palette</span>

                    <div class="studio-content">

                        <p>ARTIST WORKSPACE</p>

                        <h3>Bagikan Karyamu</h3>

                        <span>
                            Jadikan kreativitasmu bagian dari koleksi seni digital LUMORA.
                        </span>

                        <a href="artist/tambah_karya.php">
                            <span class="material-symbols-outlined">add</span>
                            Unggah Karya Sekarang
                        </a>

                    </div>

                </div>

            </aside>

        </div>

    </main>

</div>

<script src="assets/js/dashboard_artist.js"></script>

</body>
</html>
