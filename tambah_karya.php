
<?php
session_start();
require_once "koneksi.php";


// Periksa apakah pengguna sudah login
if (!isset($_SESSION["id_user"])) {
    header("Location: login.html");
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


$pesan = "";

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

    $judul = trim($_POST["judul"] ?? "");
    $id_kategori = $_POST["id_kategori"] ?? "";
    $tahun = $_POST["tahun_pembuatan"] ?? "";
    $media = trim($_POST["media_bahan"] ?? "");
    $dimensi = trim($_POST["dimensi_fisik"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $catatanKurator = trim($_POST["catatan_kurator"] ?? "");
    $status = $_POST["simpan_karya"] ?? "";

    if (
        $judul === "" ||
        !ctype_digit((string)$id_kategori) ||
        !ctype_digit((string)$tahun) ||
        (int)$tahun < 1000 ||
        (int)$tahun > (int)date("Y") ||
        $media === "" ||
        $dimensi === "" ||
        $deskripsi === "" ||
        $catatanKurator === ""
    ) {
        $pesan = "Mohon lengkapi seluruh informasi karya dengan benar.";
    }

    elseif (!in_array($status, ["draft", "pending"], true)) {
        $pesan = "Pilihan status tidak valid.";
    }

    elseif (
        !isset($_FILES["gambar"]) ||
        $_FILES["gambar"]["error"] !== UPLOAD_ERR_OK
    ) {
        $kode_upload = $_FILES["gambar"]["error"] ?? UPLOAD_ERR_NO_FILE;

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
                $pesan = "Silakan pilih gambar karya.";
                break;
        }
    }

    else {

        $file = $_FILES["gambar"];

        // Maksimal 25 MB
        if ($file["size"] > 25 * 1024 * 1024) {
            $pesan = "Ukuran gambar maksimal 25 MB.";
        }

        else {

            $info_gambar = getimagesize($file["tmp_name"]);

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file["tmp_name"]);

            $format_diizinkan = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/tiff" => "tif",
                "image/x-tiff" => "tif"
            ];

            if (
                !$info_gambar ||
                !isset($format_diizinkan[$mime])
            ) {
                $pesan = "Format gambar harus JPG, PNG, atau TIFF.";
            }

            elseif (
                max($info_gambar[0], $info_gambar[1]) < 2500
            ) {
                $pesan = "Resolusi gambar minimal 2500 piksel pada sisi terpanjang.";
            }

            else {

                $nama_file = uniqid("karya_", true)
                           . "." . $format_diizinkan[$mime];

                $folder = "assets/images/karya/";

                if (!is_dir($folder)) {
                    mkdir($folder, 0755, true);
                }

                $lokasi = $folder . $nama_file;

                if (move_uploaded_file(
                    $file["tmp_name"],
                    $lokasi
                )) {

                    $sql = "INSERT INTO karya_seni
                    (
                        id_user,
                        id_kategori,
                        judul,
                        tahun_pembuatan,
                        media_bahan,
                        dimensi_fisik,
                        catatan_kurator,
                        deskripsi,
                        gambar,
                        status_moderasi
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                    $stmt = mysqli_prepare($conn, $sql);

                    mysqli_stmt_bind_param(
                        $stmt,
                        "iisissssss",
                        $id_user,
                        $id_kategori,
                        $judul,
                        $tahun,
                        $media,
                        $dimensi,
                        $catatanKurator,
                        $deskripsi,
                        $lokasi,
                        $status
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        $pesan = $status === "draft"
                            ? "Karya berhasil disimpan sebagai draf."
                            : "Karya berhasil diajukan dan masuk ke antrean moderasi admin.";
                    } else {
                        unlink($lokasi);
                        $pesan = "Gagal menyimpan karya.";
                    }

                    mysqli_stmt_close($stmt);

                } else {
                    $pesan = "Gagal mengunggah gambar.";
                }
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
    ORDER BY k.tanggal_upload DESC";

$stmt_karya = mysqli_prepare($conn, $sql_karya);

mysqli_stmt_bind_param($stmt_karya, "i", $id_user);
mysqli_stmt_execute($stmt_karya);

$result_karya = mysqli_stmt_get_result($stmt_karya);

// Hitung jumlah status
$total = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS jumlah FROM karya_seni"
))["jumlah"];

$pending = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS jumlah FROM karya_seni
     WHERE status_moderasi = 'pending'"
))["jumlah"];

$approved = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS jumlah FROM karya_seni
     WHERE status_moderasi = 'approved'"
))["jumlah"];

$rejected = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS jumlah FROM karya_seni
     WHERE status_moderasi = 'rejected'"
))["jumlah"];

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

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
    require __DIR__ . "/partials/artist_sidebar.php";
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

                <a href="#form-karya" class="top-upload">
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
                    <h1>Unggah Karya Baru</h1>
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

                <div class="form-left">

                    <div class="field">
                        <label>JUDUL KARYA SENI <b>*</b></label>

                        <input
                            type="text"
                            name="judul"
                            placeholder="contoh: 'Binar Pesisir Timur'"
                            maxlength="150"
                            required
                        >
                    </div>


                    <div class="field-row">

                        <div class="field">
                            <label>KATEGORI KARYA <b>*</b></label>

                            <select name="id_kategori" required>
                                <option value="">Pilih Klasifikasi Media</option>

                                <?php while ($kat = mysqli_fetch_assoc($result_kategori)): ?>
                                    <option value="<?= $kat["id_kategori"] ?>">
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
                                required
                            >
                        </div>

                    </div>


                    <div class="field">
                        <div class="label-row">
                            <label>CATATAN KURATOR <b>*</b></label>
                            <small>Ditampilkan saat Preview</small>
                        </div>

                        <textarea
                            name="catatan_kurator"
                            rows="3"
                            maxlength="500"
                            placeholder="Tuliskan catatan singkat yang akan tampil pada pratinjau publik..."
                            required
                        ></textarea>
                    </div>

                    <div class="field">
                        <div class="label-row">
                            <label>TINJAUAN KURATOR <b>*</b></label>
                            <small>Hanya tampil setelah login</small>
                        </div>

                        <textarea
                            name="deskripsi"
                            rows="6"
                            placeholder="Jelaskan gagasan, makna, latar belakang, dan proses penciptaan karya..."
                            required
                        ></textarea>
                    </div>

                </div>


                <!-- BAGIAN GAMBAR -->
                <div class="form-right">

                    <div class="field">
                        <label>BERKAS VISUAL BERESOLUSI TINGGI <b>*</b></label>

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
                                required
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
                        SIMPAN SEBAGAI DRAF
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
                    <span>Rejected (<?= $rejected ?>)</span>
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
                                        <?= strtoupper(htmlspecialchars($karya["status_moderasi"])) ?>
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

inputGambar.addEventListener("change", function () {
    if (this.files.length > 0) {
        namaFile.textContent = this.files[0].name;
    }
});
</script>

</body>
</html>
