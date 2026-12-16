
<?php
session_start();
require_once __DIR__ . "/../config/koneksi.php";


// Periksa apakah pengguna sudah login
if (!isset($_SESSION["id_user"])) {
    header("Location: ../auth/login.html");
    exit;
}

$id_user = $_SESSION["id_user"];

// Ambil informasi pengguna
$stmt_user = mysqli_prepare(
    $conn,
    "SELECT nama, role, foto_profil FROM users WHERE id_user = ?"
);

mysqli_stmt_bind_param($stmt_user, "i", $id_user);
mysqli_stmt_execute($stmt_user);

$user = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt_user)
);

mysqli_stmt_close($stmt_user);

$fotoProfil = $user["foto_profil"] ?? "";

if ($fotoProfil !== "") {
    $fotoProfil = htmlspecialchars($fotoProfil, ENT_QUOTES, "UTF-8");
}

// Hanya artist yang boleh mengakses halaman ini
if (!$user || $user["role"] !== "artist") {
    http_response_code(403);
    die("Akses ditolak! Halaman ini hanya dapat diakses oleh seniman.");
}

if (empty($_SESSION["csrf_artist"])) {
    $_SESSION["csrf_artist"] = bin2hex(random_bytes(32));
}

$pesan = $_SESSION["pesan_karya"] ?? "";
unset($_SESSION["pesan_karya"]);

if (isset($_GET["edit"])) {
    $editKaryaId = filter_var($_GET["edit"], FILTER_VALIDATE_INT);

    if (!$editKaryaId) {
        http_response_code(404);
        die("Karya tidak ditemukan.");
    }
} elseif (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["id_karya"]) &&
    $_POST["id_karya"] !== ""
) {
    $editKaryaId = filter_var($_POST["id_karya"], FILTER_VALIDATE_INT);

    if (!$editKaryaId) {
        http_response_code(404);
        die("Karya tidak ditemukan.");
    }
} else {
    $editKaryaId = null;
}

$isEdit = $editKaryaId !== null;
$karyaEdit = null;

if ($isEdit) {
    $stmt_edit = mysqli_prepare(
        $conn,
        "SELECT *
         FROM karya_seni
         WHERE id_karya = ?
         AND id_user = ?
         AND deleted_at IS NULL
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt_edit, "ii", $editKaryaId, $id_user);
    mysqli_stmt_execute($stmt_edit);
    $karyaEdit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_edit));
    mysqli_stmt_close($stmt_edit);

    if (!$karyaEdit) {
        http_response_code(404);
        die("Karya tidak ditemukan.");
    }
}

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    empty($_POST) &&
    empty($_FILES)
) {
    $pesan = "Data unggahan tidak diterima server. Ukurannya mungkin melebihi batas PHP (post_max_size).";
}

// Ambil kategori
$result_kategori = mysqli_query(
    $conn,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);

// Proses penyimpanan karya
if (isset($_POST["simpan_karya"])) {

    $token = $_POST["csrf_token"] ?? "";
    $judul = trim($_POST["judul"] ?? "");
    $id_kategori = $_POST["id_kategori"] ?? "";
    $tahun = $_POST["tahun_pembuatan"] ?? "";
    $media = trim($_POST["media_bahan"] ?? "");
    $dimensi = trim($_POST["dimensi_fisik"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $status = $_POST["simpan_karya"] ?? "";

    if (
        empty($_SESSION["csrf_artist"]) ||
        !hash_equals($_SESSION["csrf_artist"], $token)
    ) {
        $pesan = "Permintaan tidak valid. Muat ulang halaman dan coba lagi.";
    } elseif (
        $judul === "" ||
        !ctype_digit((string)$id_kategori) ||
        !ctype_digit((string)$tahun) ||
        (int)$tahun < 1000 ||
        (int)$tahun > (int)date("Y") ||
        $media === "" ||
        $dimensi === "" ||
        $deskripsi === ""
    ) {
        $pesan = "Mohon lengkapi seluruh informasi karya dengan benar.";
    }

    elseif (!in_array($status, ["draft", "pending"], true)) {
        $pesan = "Pilihan status tidak valid.";
    }

    else {
        $kode_upload = $_FILES["gambar"]["error"] ?? UPLOAD_ERR_NO_FILE;
        $adaGambarBaru = $kode_upload !== UPLOAD_ERR_NO_FILE;

        if (!$adaGambarBaru && !$isEdit) {
            $pesan = "Silakan pilih gambar karya.";
        } elseif ($adaGambarBaru && $kode_upload !== UPLOAD_ERR_OK) {
            switch ($kode_upload) {
                case UPLOAD_ERR_INI_SIZE:
                    $pesan = "Ukuran file melebihi batas upload server (upload_max_filesize).";
                    break;
                case UPLOAD_ERR_FORM_SIZE:
                    $pesan = "Ukuran file melebihi batas yang ditentukan formulir.";
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $pesan = "Upload terputus sebelum selesai. Silakan coba lagi.";
                    break;
                case UPLOAD_ERR_NO_TMP_DIR:
                    $pesan = "Upload gagal karena folder sementara server tidak tersedia.";
                    break;
                case UPLOAD_ERR_CANT_WRITE:
                    $pesan = "Server tidak dapat menulis file yang diunggah.";
                    break;
                case UPLOAD_ERR_EXTENSION:
                    $pesan = "Upload dihentikan oleh konfigurasi ekstensi PHP.";
                    break;
                default:
                    $pesan = "Gagal mengunggah gambar.";
                    break;
            }
        }

        $lokasi = null;

        if ($adaGambarBaru && $pesan === "") {
            $file = $_FILES["gambar"];

            if ($file["size"] > 25 * 1024 * 1024) {
                $pesan = "Ukuran gambar maksimal 25 MB.";
            } else {
                $info_gambar = getimagesize($file["tmp_name"]);
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = $finfo ? finfo_file($finfo, $file["tmp_name"]) : false;
                unset($finfo);

                $format_diizinkan = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/tiff" => "tif",
                    "image/x-tiff" => "tif"
                ];

                if (!$info_gambar || !isset($format_diizinkan[$mime])) {
                    $pesan = "Format gambar harus JPG, PNG, atau TIFF.";
                } elseif (max($info_gambar[0], $info_gambar[1]) < 2500) {
                    $pesan = "Resolusi gambar minimal 2500 piksel pada sisi terpanjang.";
                } else {
                    $nama_file = uniqid("karya_", true) . "." . $format_diizinkan[$mime];
                    $uploadDirectory = __DIR__ . "/../assets/images/karya/";
                    $folder = "assets/images/karya/";

                    if (
                        !is_dir($uploadDirectory) &&
                        !mkdir($uploadDirectory, 0755, true) &&
                        !is_dir($uploadDirectory)
                    ) {
                        $pesan = "Folder penyimpanan gambar tidak dapat dibuat.";
                    } else {
                        $lokasi = $folder . $nama_file;

                        if (
                            !move_uploaded_file(
                                $file["tmp_name"],
                                $uploadDirectory . $nama_file
                            )
                        ) {
                            $lokasi = null;
                            $pesan = "Gagal mengunggah gambar.";
                        }
                    }
                }
            }
        }

        if ($pesan === "") {
            $gambar = $lokasi ?? ($karyaEdit["gambar"] ?? "");

            if ($isEdit) {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE karya_seni
                     SET id_kategori = ?, judul = ?, tahun_pembuatan = ?,
                         media_bahan = ?, dimensi_fisik = ?, catatan_kurator = NULL,
                         deskripsi = ?, gambar = ?, status_moderasi = ?,
                     alasan_revisi = NULL, catatan_revisi = NULL, updated_at = NOW()
                     WHERE id_karya = ? AND id_user = ? AND deleted_at IS NULL"
                );

                $idKategoriInt = (int)$id_kategori;
                $tahunInt = (int)$tahun;
                mysqli_stmt_bind_param(
                    $stmt,
                    "isisssssii",
                    $idKategoriInt,
                    $judul,
                    $tahunInt,
                    $media,
                    $dimensi,
                    $deskripsi,
                    $gambar,
                    $status,
                    $editKaryaId,
                    $id_user
                );
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO karya_seni
                    (
                        id_user, id_kategori, judul, tahun_pembuatan, media_bahan,
                        dimensi_fisik, deskripsi, gambar, status_moderasi
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "iisisssss",
                    $id_user,
                    $id_kategori,
                    $judul,
                    $tahun,
                    $media,
                    $dimensi,
                    $deskripsi,
                    $gambar,
                    $status
                );
            }

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);

                if ($isEdit) {
                    header("Location: dashboard_artist.php?pesan=karya_diperbarui");
                    exit;
                }

                $pesan = $status === "draft"
                    ? "Karya berhasil disimpan sebagai draf."
                    : "Karya berhasil diajukan dan masuk ke antrean moderasi admin.";

                $_SESSION["csrf_artist"] = bin2hex(random_bytes(32));
                $_SESSION["pesan_karya"] = $pesan;
                header("Location: tambah_karya.php");
                exit;
            } else {
                mysqli_stmt_close($stmt);

                if ($lokasi !== null && is_file($lokasi)) {
                    unlink($lokasi);
                }

                $pesan = $isEdit ? "Gagal memperbarui karya." : "Gagal menyimpan karya.";
            }
        }
    }
}

// Ambil daftar koleksi karya
$sql_karya = "SELECT
    k.*,
    kat.nama_kategori
    FROM karya_seni k
    LEFT JOIN kategori kat
    ON k.id_kategori = kat.id_kategori
    WHERE k.id_user = ?
    AND k.deleted_at IS NULL
    ORDER BY k.tanggal_upload DESC";

$stmt_karya = mysqli_prepare($conn, $sql_karya);

mysqli_stmt_bind_param($stmt_karya, "i", $id_user);
mysqli_stmt_execute($stmt_karya);

$result_karya = mysqli_stmt_get_result($stmt_karya);

// Hitung jumlah status
$stmt_statistik = mysqli_prepare(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(status_moderasi = 'pending') AS pending,
        SUM(status_moderasi = 'approved') AS approved,
        SUM(status_moderasi = 'rejected') AS rejected
     FROM karya_seni
     WHERE id_user = ? AND deleted_at IS NULL"
);
mysqli_stmt_bind_param($stmt_statistik, "i", $id_user);
mysqli_stmt_execute($stmt_statistik);
$statistik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_statistik));
$total = (int)($statistik["total"] ?? 0);
$pending = (int)($statistik["pending"] ?? 0);
$approved = (int)($statistik["approved"] ?? 0);
$rejected = (int)($statistik["rejected"] ?? 0);

$nilaiForm = $_SERVER["REQUEST_METHOD"] === "POST"
    ? $_POST
    : ($karyaEdit ?? []);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="../">

    <title>Unggah Karya | LUMORA</title>

    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/admin_workspace.css">
    <link rel="stylesheet" href="assets/css/admin_sidebar.css">

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
</head>

<body class="admin-body">

<div class="admin-layout">

    <!-- SIDEBAR -->
    <?php
    $artistSidebarName = $user["nama"];
    $artistSidebarPhoto = $user["foto_profil"] ?? "";
    $artistSidebarActive = "artworks";
    require __DIR__ . "/../partials/artist_sidebar.php";
    ?>


    <!-- MAIN CONTENT -->
    <main class="admin-main">

        <div class="topbar">
            <div class="breadcrumb">
                <span>PORTAL</span>
                <span>/</span>
                <strong>WORKSPACE INTERNAL</strong>
            </div>

            <div class="topbar-actions">
                <span class="material-symbols-outlined">notifications</span>

                <a href="artist/tambah_karya.php#form-karya" class="top-upload">
                    + Unggah Karya
                </a>

                <span class="material-symbols-outlined">account_circle</span>
            </div>
        </div>


        <!-- FORM TAMBAH KARYA -->
        <section class="upload-section" id="form-karya">

            <div class="section-heading">
                <div>
                    <p>FORMULIR PENDAFTARAN</p>
                    <h1><?= $isEdit ? "Edit Karya" : "Unggah Karya Baru" ?></h1>
                </div>

                <span class="archive-standard">
                    <span class="material-symbols-outlined">verified_user</span>
                    Standardisasi Arsip Lumora
                </span>
            </div>

            <?php if ($pesan !== ""): ?>
                <div class="notification-message">
                    <?= htmlspecialchars($pesan) ?>
                </div>
            <?php endif; ?>


            <form method="POST"
                  enctype="multipart/form-data"
                  class="artwork-form">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["csrf_artist"], ENT_QUOTES, "UTF-8") ?>">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id_karya" value="<?= (int)$editKaryaId ?>">
                <?php endif; ?>

                <div class="form-left">

                    <div class="field">
                        <label>JUDUL KARYA SENI <b>*</b></label>

                        <input
                            type="text"
                            name="judul"
                            placeholder="contoh: 'Binar Pesisir Timur'"
                            maxlength="150"
                            value="<?= htmlspecialchars((string)($nilaiForm["judul"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                            required
                        >
                    </div>


                    <div class="field-row">

                        <div class="field">
                            <label>KATEGORI KARYA <b>*</b></label>

                            <select name="id_kategori" required>
                                <option value="">Pilih Klasifikasi Media</option>

                                <?php while ($kat = mysqli_fetch_assoc($result_kategori)): ?>
                                    <option value="<?= $kat["id_kategori"] ?>"
                                        <?= (string)($nilaiForm["id_kategori"] ?? "") === (string)$kat["id_kategori"] ? "selected" : "" ?>>
                                        <?= htmlspecialchars($kat["nama_kategori"]) ?>
                                    </option>
                                <?php endwhile; ?>

                            </select>
                        </div>

                        <div class="field">
                            <label>TAHUN PEMBUATAN <b>*</b></label>

                            <input
                                type="number"
                                name="tahun_pembuatan"
                                min="1000"
                                max="<?= date('Y') ?>"
                                placeholder="2024"
                                value="<?= htmlspecialchars((string)($nilaiForm["tahun_pembuatan"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                required
                            >
                        </div>

                    </div>


                    <div class="field-row">

                        <div class="field">
                            <label>MEDIA & BAHAN <b>*</b></label>

                            <input
                                type="text"
                                name="media_bahan"
                                placeholder="contoh: Minyak di atas Kanvas"
                                maxlength="150"
                                value="<?= htmlspecialchars((string)($nilaiForm["media_bahan"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                required
                            >
                        </div>

                        <div class="field">
                            <label>DIMENSI FISIK <b>*</b></label>

                            <input
                                type="text"
                                name="dimensi_fisik"
                                placeholder="contoh: 100 x 80 cm"
                                maxlength="100"
                                value="<?= htmlspecialchars((string)($nilaiForm["dimensi_fisik"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                required
                            >
                        </div>

                    </div>


                    <div class="field">
                        <div class="label-row">
                            <label>DESKRIPSI KARYA <b>*</b></label>
                        </div>

                        <textarea
                            name="deskripsi"
                            rows="6"
                            placeholder="Jelaskan gagasan, makna, latar belakang, dan proses penciptaan karya..."
                            required
                        ><?= htmlspecialchars((string)($nilaiForm["deskripsi"] ?? ""), ENT_QUOTES, "UTF-8") ?></textarea>
                    </div>

                </div>


                <!-- BAGIAN GAMBAR -->
                <div class="form-right">

                    <div class="field">
                        <label>BERKAS VISUAL BERESOLUSI TINGGI <?= $isEdit ? "" : "<b>*</b>" ?></label>

                        <?php if ($isEdit && !empty($karyaEdit["gambar"])): ?>
                            <p>Gambar saat ini: <?= htmlspecialchars(basename($karyaEdit["gambar"]), ENT_QUOTES, "UTF-8") ?>. Pilih gambar baru jika ingin menggantinya.</p>
                        <?php endif; ?>

                        <div class="upload-box">

                            <span class="material-symbols-outlined upload-icon">
                                cloud_upload
                            </span>

                            <strong>Tarik & lepas berkas di sini</strong>

                            <p>atau klik untuk memilih arsip master</p>

                            <input
                                type="file"
                                name="gambar"
                                id="gambar"
                                accept=".jpg,.jpeg,.png,.tif,.tiff"
                                <?= $isEdit ? "" : "required" ?>
                            >

                            <label for="gambar" class="file-button">
                                <span class="material-symbols-outlined">upload_file</span>
                                Pilih File dari Perangkat
                            </label>

                            <small id="file-name">JPG • PNG • TIFF (MAKS 25 MB)</small>
                            <small>MIN. 2500PX SISI TERPANJANG</small>

                        </div>
                    </div>


                    <div class="policy-box">

                        <span class="material-symbols-outlined">
                            gavel
                        </span>

                        <div>
                            <strong>KEBIJAKAN MODERASI LUMORA</strong>

                            <p>
                                Karya yang berhasil diunggah akan memiliki
                                status Pending dan ditinjau oleh Dewan
                                Kurator Lumora dalam 1-3 hari kerja sebelum
                                terbit di galeri publik. Pastikan orisinalitas
                                hak cipta terjamin.
                            </p>
                        </div>

                    </div>

                </div>


                <!-- TOMBOL -->
                <div class="form-actions">

                    <button
                        type="submit"
                        name="simpan_karya"
                        value="draft"
                        class="btn-draft"
                    >
                        <span class="material-symbols-outlined">bookmark</span>
                        <?= $isEdit ? "SIMPAN PERUBAHAN SEBAGAI DRAF" : "SIMPAN SEBAGAI DRAF" ?>
                    </button>

                    <button
                        type="submit"
                        name="simpan_karya"
                        value="pending"
                        class="btn-submit"
                    >
                        <span class="material-symbols-outlined">send</span>
                        SIMPAN & AJUKAN MODERASI
                    </button>

                </div>

            </form>

        </section>


        <!-- DAFTAR KOLEKSI -->
        <section class="collection-section">

            <div class="collection-heading">
                <div>
                    <p>INVENTARIS • STUDIO</p>
                    <h2>Koleksi Karya Terdaftar</h2>
                </div>

                <div class="collection-stats">
                    <span>Semua (<?= $total ?>)</span>
                    <span>Pending (<?= $pending ?>)</span>
                    <span>Approved (<?= $approved ?>)</span>
                    <span>Perlu Revisi (<?= $rejected ?>)</span>
                </div>
            </div>


            <div class="collection-table">

                <table>
                    <thead>
                        <tr>
                            <th>KARYA</th>
                            <th>KATEGORI</th>
                            <th>TAHUN</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php while ($karya = mysqli_fetch_assoc($result_karya)): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($karya["judul"]) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($karya["nama_kategori"] ?? "-") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($karya["tahun_pembuatan"] ?? "-") ?>
                                </td>

                                <td>
                                    <span class="status status-<?= htmlspecialchars($karya["status_moderasi"]) ?>">
                                        <?= strtoupper(htmlspecialchars(
                                            $karya["status_moderasi"] === "rejected"
                                                ? "Perlu Revisi"
                                                : $karya["status_moderasi"]
                                        )) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    </tbody>
                </table>

            </div>

        </section>

    </main>

</div>


<script>
const inputGambar = document.getElementById("gambar");
const namaFile = document.getElementById("file-name");
const formKarya = document.querySelector(".artwork-form");
let sedangMengirim = false;

inputGambar.addEventListener("change", function () {
    if (this.files.length > 0) {
        namaFile.textContent = this.files[0].name;
    }
});

formKarya.addEventListener("submit", function (event) {
    if (sedangMengirim) {
        event.preventDefault();
        return;
    }

    sedangMengirim = true;
});
</script>

</body>
</html>
