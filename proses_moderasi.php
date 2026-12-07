
<?php

session_start();

require_once __DIR__ . "/koneksi.php";

// Pastikan hanya Admin yang dapat memproses moderasi
if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.html");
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

// Validasi ID dan aksi
if (
    !$id_karya ||
    !in_array($aksi, ["approved", "rejected"], true)
) {
    header("Location: moderasi_seni.php?pesan=tidak_valid");
    exit;
}

// Hanya karya pending yang boleh diproses
$stmt = mysqli_prepare(
    $conn,
    "UPDATE karya_seni
     SET status_moderasi = ?, updated_at = NOW()
     WHERE id_karya = ?
     AND status_moderasi = 'pending'
     AND deleted_at IS NULL"
);

mysqli_stmt_bind_param($stmt, "si", $aksi, $id_karya);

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
