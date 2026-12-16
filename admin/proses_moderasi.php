
<?php

session_start();

require_once __DIR__ . "/../config/koneksi.php";

// Pastikan hanya Admin yang dapat memproses moderasi
if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../auth/login.html");
    exit;
}

// Pastikan metode request POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: moderasi_seni.php");
    exit;
}

// Validasi token keamanan
$token = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_moderasi"]) ||
    !hash_equals($_SESSION["csrf_moderasi"], $token)
) {
    header("Location: moderasi_seni.php?pesan=tidak_valid");
    exit;
}

// Ambil data
$id_karya = filter_input(INPUT_POST, "id_karya", FILTER_VALIDATE_INT);
$aksi = $_POST["aksi"] ?? "";
$catatanKuratorInput = $_POST["catatan_kurator"] ?? "";
$catatanKurator = is_string($catatanKuratorInput) ? trim($catatanKuratorInput) : "";
$alasanRevisiInput = $_POST["alasan_revisi"] ?? "";
$catatanRevisiInput = $_POST["catatan_revisi"] ?? "";
$alasanRevisi = is_string($alasanRevisiInput) ? trim($alasanRevisiInput) : "";
$catatanRevisi = is_string($catatanRevisiInput) ? trim($catatanRevisiInput) : "";
$alasanRevisiValid = [
    "Kualitas dokumentasi visual",
    "Kelengkapan informasi karya",
    "Orisinalitas dan hak cipta",
    "Kedalaman konsep dan catatan kuratorial",
    "Kesesuaian kategori dan data teknis",
    "Lainnya"
];

// Validasi ID dan aksi
if (
    !$id_karya ||
    !in_array($aksi, ["approved", "rejected"], true)
    || (
        $aksi === "approved" &&
        (
            $catatanKurator === "" ||
            strlen($catatanKurator) > 2000
        )
    )
    || (
        $aksi === "rejected" &&
        (
            !in_array($alasanRevisi, $alasanRevisiValid, true) ||
            $catatanRevisi === "" ||
            strlen($catatanRevisi) > 8000
        )
    )
) {
    header("Location: moderasi_seni.php?pesan=tidak_valid");
    exit;
}

// Hanya karya pending yang boleh diproses
$stmt = mysqli_prepare(
    $conn,
    "UPDATE karya_seni
     SET status_moderasi = ?, alasan_revisi = ?, catatan_revisi = ?,
         catatan_kurator = ?, updated_at = NOW()
     WHERE id_karya = ?
     AND status_moderasi = 'pending'
     AND deleted_at IS NULL"
);

$alasanSimpan = $aksi === "rejected" ? $alasanRevisi : null;
$catatanSimpan = $aksi === "rejected" ? $catatanRevisi : null;
$catatanKuratorSimpan = $aksi === "approved" ? $catatanKurator : null;

mysqli_stmt_bind_param(
    $stmt,
    "ssssi",
    $aksi,
    $alasanSimpan,
    $catatanSimpan,
    $catatanKuratorSimpan,
    $id_karya
);

if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    header("Location: moderasi_seni.php?status=pending&pesan=berhasil");
    exit;
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

header("Location: moderasi_seni.php?status=pending&pesan=gagal");
exit;

?>
