<?php

session_start();

// Ambil ID karya dari URL
$id_karya = $_GET["id"] ?? "";

if (!is_string($id_karya) || !ctype_digit($id_karya) || (int) $id_karya < 1) {
    die("Karya tidak ditemukan.");
}

if (!isset($_SESSION["id_user"])) {
    header(
        "Location: auth/login.html?redirect=detail_karya.php&id=" .
        urlencode($id_karya)
    );
    exit;
}

require_once __DIR__ . "/config/koneksi.php";

// Ambil data karya, seniman, dan kategori
$sql = "SELECT
            k.id_karya,
            k.judul,
            k.deskripsi,
            k.gambar,
            k.tanggal_upload,
            k.tahun_pembuatan,
            k.media_bahan,
            k.dimensi_fisik,
            u.nama AS nama_seniman,
            u.bio AS bio_seniman,
            u.spesialisasi AS spesialisasi_seniman,
            kat.nama_kategori
        FROM karya_seni k
        JOIN users u ON k.id_user = u.id_user
        JOIN kategori kat ON k.id_kategori = kat.id_kategori
        WHERE k.id_karya = ?
        AND k.status_moderasi = 'approved'
        AND k.deleted_at IS NULL";

$query = mysqli_prepare($conn, $sql);

if (!$query) {
    die("Terjadi kesalahan pada sistem.");
}

mysqli_stmt_bind_param($query, "i", $id_karya);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$karya = mysqli_fetch_assoc($result);

mysqli_stmt_close($query);

$isSampleKarya = false;
if (!$karya && $id_karya === "1") {
    $karya = require __DIR__ . "/data/karya_contoh.php";
    $isSampleKarya = true;
}

if (!$karya) {
    die("Karya tidak ditemukan atau belum disetujui.");
}

// Ambil lokasi gambar
$gambar = $karya["gambar"];

// Format tanggal bahasa Indonesia
$bulan = [
    1 => "Januari",
    "Februari",
    "Maret",
    "April",
    "Mei",
    "Juni",
    "Juli",
    "Agustus",
    "September",
    "Oktober",
    "November",
    "Desember"
];

$timestamp = strtotime($karya["tanggal_upload"]);

$tanggal = date("d", $timestamp) . " " .
           $bulan[(int)date("n", $timestamp)] . " " .
           date("Y", $timestamp);

$tahunKarya = $karya["tahun_pembuatan"] ?? date("Y", $timestamp);
$mediaKarya = $karya["media_bahan"] ?? "";
$dimensiKarya = $karya["dimensi_fisik"] ?? "";
$bioSeniman = trim(
    $karya["bio_seniman"] ??
    $karya["artist_bio"] ??
    ""
);
$spesialisasiSeniman = trim(
    $karya["spesialisasi_seniman"] ??
    $karya["spesialisasi"] ??
    ""
);

if ($bioSeniman === "") {
    $bioSeniman = "Seniman Lumora yang membagikan karya dan proses kreatifnya melalui galeri digital.";
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($karya["judul"]) ?> | Lumora</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Material Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/detail_karya.css?v=7">
    <link rel="stylesheet" href="assets/css/responsive.css?v=2">
    <link rel="stylesheet" href="assets/css/site_navbar.css">

</head>

<body class="detail-page">

    <!-- NAVBAR -->
    <header class="site-header">
        <div class="site-nav">
            <a href="index.html" class="logo" aria-label="Lumora - Beranda">
                <img class="logo-image" src="assets/images/logo-lumora.png" alt="Lumora">
            </a>

            <nav class="nav-menu" aria-label="Navigasi utama">
                <a href="index.html">Beranda</a>
                <a href="galeri.html" class="active" aria-current="page">Galeri</a>
                <a href="panduan_kurasi.html">Panduan Kurasi</a>
            </nav>

            <div class="nav-action">
                <a href="auth/logout.php" class="login-link">Logout</a>
            </div>
        </div>
    </header>

    <main>
        <div class="detail-toolbar">
            <div class="breadcrumb">
                <a href="galeri.html">← Kembali ke Galeri</a>
                <span>/ <?= htmlspecialchars($karya["nama_kategori"]) ?></span>
                <span>/ <strong><?= htmlspecialchars($karya["judul"]) ?></strong></span>
            </div>

            <div class="toolbar-meta">
                <span class="catalog-id">
                    KATALOG ARSIP ID: #LMR-<?= htmlspecialchars((string)$tahunKarya) ?>-<?= str_pad($karya["id_karya"], 3, "0", STR_PAD_LEFT) ?>
                </span>
                <span class="viewing-mode">
                    <span class="material-symbols-outlined">visibility</span>
                    Mode Ruang Pamer
                </span>
            </div>
        </div>

        <div class="detail-layout">
            <div class="detail-main-column">
                <section class="artwork-card" aria-label="Gambar karya">
                    <div class="artwork-frame">
                        <img
                            src="<?= htmlspecialchars($gambar) ?>"
                            alt="<?= htmlspecialchars($karya["judul"]) ?>"
                            onclick="openLightbox(this.src)"
                        >
                    </div>
                    <div class="artwork-caption">
                        <strong><?= htmlspecialchars($karya["judul"]) ?></strong>
                        <span><?= htmlspecialchars($karya["nama_seniman"]) ?></span>
                    </div>
                </section>

                <section class="specification-card">
                    <div class="card-heading">
                        <h2>Spesifikasi Konservasi &amp; Fisik</h2>
                        <span class="material-symbols-outlined" aria-hidden="true">straighten</span>
                    </div>

                    <div class="specification-grid">
                        <div class="specification-item">
                            <span>Tahun Cipta</span>
                            <strong><?= htmlspecialchars((string)$tahunKarya) ?></strong>
                            <small>Era Kontemporer</small>
                        </div>
                        <div class="specification-item">
                            <span>Dimensi Kanvas</span>
                            <strong><?= htmlspecialchars($dimensiKarya !== "" ? $dimensiKarya : "Tidak dicantumkan") ?></strong>
                            <small>Ukuran karya</small>
                        </div>
                        <div class="specification-item">
                            <span>Media &amp; Bahan</span>
                            <strong><?= htmlspecialchars($mediaKarya !== "" ? $mediaKarya : "Tidak dicantumkan") ?></strong>
                            <small>Informasi seniman</small>
                        </div>
                        <div class="specification-item">
                            <span>Tanggal Arsip</span>
                            <strong><?= htmlspecialchars($tanggal) ?></strong>
                            <small>Catatan koleksi</small>
                        </div>
                    </div>

                    <?php if (!empty($karya["palet_warna"])): ?>
                        <div class="palette-section">
                            <div class="palette-heading">
                                <span>Palet Spektrum Dominan</span>
                                <span>Refleksi warna karya</span>
                            </div>
                            <div class="palette-bar" aria-hidden="true">
                                <span></span><span></span><span></span><span></span>
                            </div>
                            <div class="palette-labels">
                                <?php foreach ($karya["palet_warna"] as $warna): ?>
                                    <span>
                                        <?= htmlspecialchars($warna["nama"]) ?>
                                        (<?= htmlspecialchars($warna["persentase"]) ?>)
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>
            </div>

            <aside class="detail-sidebar">
                <section class="artist-panel">
                    <span class="approval-badge <?= $isSampleKarya ? "sample" : "approved" ?>">
                        <span class="material-symbols-outlined">
                            <?= $isSampleKarya ? "palette" : "verified" ?>
                        </span>
                        <?= $isSampleKarya ? "Karya Contoh" : "Approved oleh Dewan Kurator Lumora" ?>
                    </span>
                    <span class="access-label">
                        <?= $isSampleKarya ? "CONTOH KONTEN GALERI" : "AKSES TERKURASI" ?>
                    </span>
                    <p class="category"><?= htmlspecialchars($karya["nama_kategori"]) ?> (Koleksi)</p>
                    <h1><?= htmlspecialchars($karya["judul"]) ?></h1>

                    <div class="artist-profile">
                        <span class="artist-avatar material-symbols-outlined">person</span>
                        <div class="artist-profile-copy">
                            <div class="artist-profile-heading">
                                <strong><?= htmlspecialchars($karya["nama_seniman"]) ?></strong>
                                <span><?= htmlspecialchars($spesialisasiSeniman !== "" ? $spesialisasiSeniman : "Seniman Lumora") ?></span>
                            </div>
                            <p><?= htmlspecialchars($bioSeniman) ?></p>
                        </div>
                    </div>
                </section>

                <section class="curatorial-panel">
                    <h2>
                        <span class="material-symbols-outlined">auto_stories</span>
                        Deskripsi Karya
                    </h2>
                    <p class="curatorial-copy">
                        <?= nl2br(htmlspecialchars(
                            $karya["interpretasi"] ??
                            $karya["deskripsi"] ??
                            "Karya ini mengundang pengunjung untuk mengamati pilihan bentuk, warna, dan gagasan yang disampaikan seniman."
                        )) ?>
                    </p>
                    <?php if (!empty($karya["kutipan_kurator"])): ?>
                        <blockquote>
                            <p>“<?= htmlspecialchars($karya["kutipan_kurator"]) ?>”</p>
                            <cite><?= htmlspecialchars($karya["sumber_kutipan"] ?? "Catatan kuratorial Lumora") ?></cite>
                        </blockquote>
                    <?php endif; ?>
                </section>

                <section class="exhibition-panel">
                    <div class="card-heading">
                        <h2>
                            <span class="material-symbols-outlined">museum</span>
                            Informasi Pameran
                        </h2>
                        <span class="exhibition-status">Ruang Digital</span>
                    </div>
                    <div class="exhibition-detail">
                        <span>Nama Pameran</span>
                        <strong>Koleksi Pilihan Lumora</strong>
                    </div>
                    <div class="exhibition-location">
                        <span class="material-symbols-outlined">location_on</span>
                        <div>
                            <span>Lokasi Fisik &amp; Digital</span>
                            <strong>Galeri Virtual Lumora</strong>
                            <small>Dapat diakses melalui arsip digital</small>
                        </div>
                    </div>
                    <div class="exhibition-meta">
                        <div>
                            <span>Periode</span>
                            <strong>Koleksi digital</strong>
                        </div>
                        <div>
                            <span>Kurator</span>
                            <strong>Tim Kurasi Lumora</strong>
                        </div>
                    </div>
                </section>

                <section class="provenance-panel">
                    <span class="material-symbols-outlined">verified_user</span>
                    <div>
                        <span><?= $isSampleKarya ? "CATATAN KARYA CONTOH" : "CATATAN ARSIP DIGITAL" ?></span>
                        <p>
                            <?= $isSampleKarya
                                ? "Konten contoh dan sumber gambar dapat disunting pada data/karya_contoh.php."
                                : "Informasi karya ditampilkan berdasarkan data koleksi yang tersimpan di Lumora." ?>
                        </p>
                    </div>
                    <?php if (!$isSampleKarya): ?>
                        <strong>ARSIP<br>TERBUKA</strong>
                    <?php endif; ?>
                </section>
            </aside>
        </div>
    </main>

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-brand">
                <h2>Lumora</h2>
                <p>
                    Galeri Seni Publik Digital untuk Eksplorasi Karya Terkurasi.
                    Menampilkan spektrum karya visual kontemporer dalam ruang
                    pamer arsip terbuka tanpa batas.
                </p>
            </div>

            <div class="footer-column">
                <h4>Eksplorasi</h4>
                <a href="index.html">Beranda</a>
                <a href="galeri.html">Galeri Karya</a>
                <a href="panduan_kurasi.html">Panduan Kurasi</a>
            </div>

            <div class="footer-column">
                <h4>Institusi</h4>
                <p>
                    Platform nirlaba untuk preservasi, dokumentasi,
                    dan dialog publik estetika visual.
                </p>
            </div>
        </div>

        <div class="footer-bottom">
            <p>© 2026 Lumora Public Art Gallery. Seluruh hak cipta dilindungi.</p>
            <span>Arsip Terbuka <b>•</b> Kurasi Non-Komersial</span>
        </div>
    </footer>

    <!-- LIGHTBOX -->
    <div class="lightbox" id="lightbox">

        <span class="close-lightbox" onclick="closeLightbox()">
            &times;
        </span>

        <img id="lightbox-image" src="" alt="Tampilan gambar karya">

    </div>

    <!-- JAVASCRIPT -->
    <script src="assets/js/detail_karya.js"></script>

</body>
</html>
