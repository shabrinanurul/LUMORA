
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// Pastikan pengguna sudah login dan memiliki role artist
if (
    !isset($_SESSION["id_user"]) ||
    ($_SESSION["role"] ?? "") !== "artist"
) {
    header("Location: ../auth/login.html");
    exit;
}

$id_user = (int) $_SESSION["id_user"];
$pesan = "";
$tipe_pesan = "";

// Ambil data profil artist
$query = mysqli_prepare(
    $conn,
    "SELECT * FROM users WHERE id_user = ? LIMIT 1"
);

if (!$query) {
    error_log(mysqli_error($conn));
    http_response_code(500);
    exit("Data profil tidak dapat dimuat.");
}

mysqli_stmt_bind_param($query, "i", $id_user);
if (!mysqli_stmt_execute($query)) {
    error_log(mysqli_stmt_error($query));
    mysqli_stmt_close($query);
    http_response_code(500);
    exit("Data profil tidak dapat dimuat.");
}

$result = mysqli_stmt_get_result($query);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($query);

if (
    !$user ||
    $user["role"] !== "artist" ||
    ($user["status_akun"] ?? "") !== "aktif"
) {
    header("Location: ../auth/login.html");
    exit;
}

// Proses pembaruan profil
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $spesialisasi = trim($_POST["spesialisasi"] ?? "");
    $lokasi_studio = trim($_POST["lokasi_studio"] ?? "");
    $bio = trim($_POST["bio"] ?? "");
    $website = trim($_POST["website"] ?? "");
    $instagram = trim($_POST["instagram"] ?? "");

    if ($nama === "" || $email === "") {
        $pesan = "Nama dan email wajib diisi.";
        $tipe_pesan = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
        $tipe_pesan = "error";

    } else {

        // Periksa apakah email digunakan pengguna lain
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users
             WHERE email = ? AND id_user != ?"
        );

        mysqli_stmt_bind_param($cek, "si", $email, $id_user);
        mysqli_stmt_execute($cek);

        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $pesan = "Email sudah digunakan akun lain.";
            $tipe_pesan = "error";

        } else {

            $foto_profil = $user["foto_profil"] ?? "";

            // Proses upload foto profil
            if (
                isset($_FILES["foto_profil"]) &&
                $_FILES["foto_profil"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES["foto_profil"]["error"] !== UPLOAD_ERR_OK) {
                    $pesan = "Upload foto gagal.";
                    $tipe_pesan = "error";

                } else {
                    $folder = __DIR__ . "/../assets/images/profil/";

                    if (!is_dir($folder)) {
                        mkdir($folder, 0755, true);
                    }

                    $file = $_FILES["foto_profil"];
                    $ukuran = $file["size"];

                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $file["tmp_name"]);
                    $format = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png"
                    ];

                    if ($ukuran > 2 * 1024 * 1024) {
                        $pesan = "Ukuran foto maksimal 2 MB.";
                        $tipe_pesan = "error";

                    } elseif (!isset($format[$mime])) {
                        $pesan = "Foto harus berformat JPG atau PNG.";
                        $tipe_pesan = "error";

                    } else {
                        $nama_file = "profil_" . $id_user . "_" .
                            bin2hex(random_bytes(8)) . "." . $format[$mime];

                        if (
                            move_uploaded_file(
                                $file["tmp_name"],
                                $folder . $nama_file
                            )
                        ) {
                            $foto_profil = "assets/images/profil/" . $nama_file;
                        } else {
                            $pesan = "Foto gagal disimpan.";
                            $tipe_pesan = "error";
                        }
                    }
                }
            }

            if ($tipe_pesan !== "error") {

                $update = mysqli_prepare(
                    $conn,
                    "UPDATE users SET
                        nama = ?,
                        email = ?,
                        spesialisasi = ?,
                        lokasi_studio = ?,
                        bio = ?,
                        website = ?,
                        instagram = ?,
                        foto_profil = ?
                     WHERE id_user = ?"
                );

                mysqli_stmt_bind_param(
                    $update,
                    "ssssssssi",
                    $nama,
                    $email,
                    $spesialisasi,
                    $lokasi_studio,
                    $bio,
                    $website,
                    $instagram,
                    $foto_profil,
                    $id_user
                );

                if (mysqli_stmt_execute($update)) {
                    $_SESSION["nama"] = $nama;

                    $pesan = "Profil berhasil diperbarui!";
                    $tipe_pesan = "success";

                    // Perbarui data yang ditampilkan
                    $user["nama"] = $nama;
                    $user["email"] = $email;
                    $user["spesialisasi"] = $spesialisasi;
                    $user["lokasi_studio"] = $lokasi_studio;
                    $user["bio"] = $bio;
                    $user["website"] = $website;
                    $user["instagram"] = $instagram;
                    $user["foto_profil"] = $foto_profil;

                } else {
                    $pesan = "Gagal memperbarui profil.";
                    $tipe_pesan = "error";
                }
            }
        }
    }
}

// Fungsi keamanan untuk menampilkan data
function e($value) {
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

$fotoProfil = trim((string) ($user["foto_profil"] ?? ""));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="../">
    <title>Pengaturan Profil | LUMORA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/profil_artist.css">
    <link rel="stylesheet" href="assets/css/admin_sidebar.css">
</head>
<body>
<?php
$artistSidebarName = $user["nama"];
$artistSidebarPhoto = $fotoProfil;
$artistSidebarActive = "settings";
require __DIR__ . "/../partials/artist_sidebar.php";
?>

<main class="admin-main main-area">
    <header class="topbar">
        <span>PORTAL / PENGATURAN PROFIL</span>
        <a href="artist/dashboard_artist.php" class="back-btn">Kembali ke Dashboard</a>
    </header>

    <div class="content">
        <section class="page-heading">
            <div>
                <div class="eyebrow">ARTIST WORKSPACE</div>
                <h1>Pengaturan Profil</h1>
                <p>Perbarui informasi dan identitas publik akun senimanmu.</p>
            </div>
        </section>

        <?php if ($pesan !== ""): ?>
            <div class="alert <?= e($tipe_pesan) ?>" role="<?= $tipe_pesan === "error" ? "alert" : "status" ?>">
                <?= e($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <section class="panel">
                <div class="panel-heading">
                    <h2>Foto Profil</h2>
                    <p>Gunakan foto JPG atau PNG dengan ukuran maksimal 2 MB.</p>
                </div>

                <div class="profile-photo">
                    <?php if ($fotoProfil !== ""): ?>
                        <img src="<?= e($fotoProfil) ?>" alt="Foto profil <?= e($user["nama"]) ?>">
                    <?php else: ?>
                        <div class="profile-photo-placeholder" aria-label="Belum ada foto profil">
                            <span class="material-symbols-outlined">person</span>
                        </div>
                    <?php endif; ?>

                    <div class="photo-info">
                        <strong><?= e($user["nama"]) ?></strong>
                        <span>ARTIST LUMORA</span>
                        <small>Foto akan ditampilkan pada profil dan ruang kerja seniman.</small>
                    </div>
                </div>

                <div class="form-group photo-upload-field">
                    <label for="foto_profil">Pilih foto baru</label>
                    <input
                        type="file"
                        id="foto_profil"
                        name="foto_profil"
                        accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                    >
                </div>
            </section>

            <section class="panel">
                <div class="panel-heading">
                    <h2>Informasi Seniman</h2>
                    <p>Informasi ini membantu pengunjung mengenal profil dan karya senimu.</p>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="nama">Nama lengkap</label>
                        <input type="text" id="nama" name="nama" value="<?= e($user["nama"]) ?>" maxlength="100" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= e($user["email"]) ?>" maxlength="150" required>
                    </div>

                    <div class="form-group">
                        <label for="spesialisasi">Spesialisasi</label>
                        <input type="text" id="spesialisasi" name="spesialisasi" value="<?= e($user["spesialisasi"]) ?>" maxlength="100">
                    </div>

                    <div class="form-group">
                        <label for="lokasi_studio">Lokasi studio</label>
                        <input type="text" id="lokasi_studio" name="lokasi_studio" value="<?= e($user["lokasi_studio"]) ?>" maxlength="150">
                    </div>

                    <div class="form-group">
                        <label for="website">Website</label>
                        <input type="url" id="website" name="website" value="<?= e($user["website"]) ?>" maxlength="255" placeholder="https://contoh.com">
                    </div>

                    <div class="form-group">
                        <label for="instagram">Instagram</label>
                        <input type="text" id="instagram" name="instagram" value="<?= e($user["instagram"]) ?>" maxlength="100" placeholder="@namaakun">
                    </div>

                    <div class="form-group full-width">
                        <label for="bio">Bio seniman</label>
                        <textarea id="bio" name="bio" rows="5" maxlength="2000"><?= e($user["bio"]) ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="artist/dashboard_artist.php" class="cancel-btn">Batal</a>
                    <button type="submit" class="save-btn">Simpan Perubahan</button>
                </div>
            </section>
        </form>
    </div>
</main>
</body>
</html>