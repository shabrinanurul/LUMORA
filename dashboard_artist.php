
<?php
session_start();

require_once __DIR__ . "/koneksi.php";

// =====================================
// CEK LOGIN
// =====================================

if (!isset($_SESSION['id_user'])) {
    header("Location: login.html");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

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
    header("Location: login.html");
    exit;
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

    <title>Dashboard Artist | LUMORA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="assets/css/dashboard_artist.css">
    <link rel="stylesheet" href="assets/css/admin_sidebar.css">
</head>

<body>

<!-- SIDEBAR -->
<?php
$artistSidebarName = $artist["nama"];
$artistSidebarPhoto = $artist["foto_profil"] ?? "";
$artistSidebarActive = "dashboard";
require __DIR__ . "/partials/artist_sidebar.php";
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

            <a href="tambah_karya.php" class="upload-button">
                <span class="material-symbols-outlined">add</span>
                Unggah Karya
            </a>

            <a href="profil.php" class="topbar-avatar">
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

                <a href="profil.php" class="edit-profile-button">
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
                        <p>REJECTED</p>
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

                        <a href="tambah_karya.php" class="add-artwork-button">
                            <span class="material-symbols-outlined">add</span>
                            Tambah Karya
                        </a>

                    </div>

                    <div class="filter-tabs">

                        <button class="filter-tab active" data-filter="all">Semua</button>
                        <button class="filter-tab" data-filter="pending">Pending</button>
                        <button class="filter-tab" data-filter="approved">Approved</button>
                        <button class="filter-tab" data-filter="rejected">Rejected</button>
                        <button class="filter-tab" data-filter="draft">Draft</button>

                    </div>

                </div>


                <!-- JUDUL KOLEKSI -->
                <div class="collection-heading">

                    <div>
                        <p>INVENTARIS • STUDIO</p>
                        <h2>Koleksi Karyaku</h2>
                    </div>

                    <a href="tambah_karya.php">Kelola Karya</a>

                </div>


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
                            $statusLabel = strtoupper(htmlspecialchars($status));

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

                                    <span>
                                        <?= $kategoriKarya ?> • <?= $tahunKarya ?>
                                    </span>

                                </div>

                            </div>

                            <div class="artwork-actions">

                                <?php if ($status === 'approved'): ?>
                                    <a href="detail_karya.php?id=<?= $idKarya ?>">Lihat</a>
                                <?php else: ?>
                                    <a href="tambah_karya.php">Kelola</a>
                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty-state" id="noArtwork">

                        <span class="material-symbols-outlined">images</span>

                        <h3>Belum Ada Karya</h3>

                        <p>Mulai unggah karya pertamamu ke galeri LUMORA.</p>

                        <a href="tambah_karya.php" class="add-artwork-button">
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
                            Perlu Perbaikan
                        </strong>
                        <p>
                            <?= $totalRejected ?> karya berstatus ditolak dan perlu diperiksa kembali.
                        </p>
                    </div>

                </div>


                <!-- PANDUAN -->
                <div class="information-card">

                    <div class="information-heading">
                        <span class="material-symbols-outlined">menu_book</span>
                        <h3>Panduan LUMORA</h3>
                    </div>

                    <p class="information-description">
                        Sebelum mengunggah karya, pastikan informasi dan dokumentasi sudah sesuai.
                    </p>

                    <ul class="guideline-list">

                        <li>
                            <span class="material-symbols-outlined">check_circle</span>
                            Gunakan gambar karya yang jelas dan berkualitas baik.
                        </li>

                        <li>
                            <span class="material-symbols-outlined">check_circle</span>
                            Isi Catatan Kurator untuk pratinjau dan Tinjauan Kurator untuk detail setelah login.
                        </li>

                        <li>
                            <span class="material-symbols-outlined">check_circle</span>
                            Pastikan karya yang diunggah merupakan karya yang memiliki izin dan hak cipta.
                        </li>

                    </ul>

                    <a href="tambah_karya.php" class="guideline-button">
                        Mulai Unggah Karya
                    </a>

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

                        <a href="tambah_karya.php">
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
