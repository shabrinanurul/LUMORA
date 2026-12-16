<?php

session_start();

require_once __DIR__ . "/../config/koneksi.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama = trim($_POST["nama"]);
    $email = trim($_POST["email"]);
    $role = $_POST["role"];
    $password = $_POST["password"];
    $confirmPassword = $_POST["confirmPassword"];

    // Validasi data
    if (
        empty($nama) ||
        empty($email) ||
        empty($password) ||
        empty($confirmPassword)
    ) {
        die("Semua kolom wajib diisi.");
    }

    // Validasi email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Format email tidak valid.");
    }

    // Validasi password
    if (strlen($password) < 8) {
        die("Password minimal 8 karakter.");
    }

    if ($password !== $confirmPassword) {
        die("Konfirmasi password tidak sesuai.");
    }

    // Registrasi hanya untuk Public dan Artist
    if (!in_array($role, ["public", "artist"], true)) {
        die("Role tidak valid.");
    }

    // Periksa email yang sudah terdaftar
    $check = mysqli_prepare(
        $conn,
        "SELECT id_user FROM users WHERE email = ?"
    );

    mysqli_stmt_bind_param($check, "s", $email);
    mysqli_stmt_execute($check);

    $result = mysqli_stmt_get_result($check);

    if (mysqli_num_rows($result) > 0) {
        die("Email sudah terdaftar. Silakan gunakan email lain.");
    }

    // Hash password
$hashedPassword = password_hash(
    $password,
    PASSWORD_DEFAULT
);

// Simpan pengguna
$status = "aktif";

$query = mysqli_prepare(
    $conn,
    "INSERT INTO users
    (nama, email, password, role, status_akun)
    VALUES (?, ?, ?, ?, ?)"
);

mysqli_stmt_bind_param(
    $query,
    "sssss",
    $nama,
    $email,
    $hashedPassword,
    $role,
    $status
);

// Jalankan query
if (mysqli_stmt_execute($query)) {

    session_regenerate_id(true);
    $_SESSION["id_user"] = mysqli_insert_id($conn);
    $_SESSION["role"] = $role;
    $_SESSION["nama"] = $nama;

    $destination = $role === "artist"
        ? "../artist/dashboard_artist.php"
        : "../index.html";

    mysqli_stmt_close($query);
    mysqli_close($conn);

    header("Location: " . $destination, true, 303);
    exit;

} else {

    echo "Registrasi gagal: " . mysqli_stmt_error($query);

}

mysqli_stmt_close($query);
mysqli_close($conn);
}