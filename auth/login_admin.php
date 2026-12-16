<?php

session_start();

require_once __DIR__ . "/../config/koneksi.php";

if (!in_array($_SERVER["REMOTE_ADDR"] ?? "", ["127.0.0.1", "::1"], true)) {
    http_response_code(403);
    exit("Pengaturan akun admin hanya dapat dibuka dari komputer lokal.");
}

$email = "admin123@gmail.com";

if (!isset($_SESSION["admin_setup_token"])) {
    $_SESSION["admin_setup_token"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION["admin_setup_token"], $submittedToken)
    ) {
        http_response_code(403);
        exit("Permintaan tidak valid. Muat ulang halaman dan coba lagi.");
    }

    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (
        !is_string($password) ||
        !is_string($confirmPassword) ||
        strlen($password) < 12
    ) {
        $error = "Password admin minimal 12 karakter.";
    } elseif ($password !== $confirmPassword) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        $findUser = mysqli_prepare(
            $conn,
            "SELECT id_user, role FROM users WHERE email = ? LIMIT 1"
        );

        if (!$findUser) {
            error_log(mysqli_error($conn));
            http_response_code(500);
            $error = "Tidak dapat memeriksa akun admin.";
        } else {
            mysqli_stmt_bind_param($findUser, "s", $email);
            mysqli_stmt_execute($findUser);
            $existingUser = mysqli_fetch_assoc(mysqli_stmt_get_result($findUser));
            mysqli_stmt_close($findUser);

            if ($existingUser && $existingUser["role"] !== "admin") {
                $error = "Email tersebut sudah digunakan oleh akun non-admin.";
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $saveUser = false;

                if ($existingUser) {
                    $saveUser = mysqli_prepare(
                        $conn,
                        "UPDATE users SET password = ? WHERE id_user = ?"
                    );

                    if ($saveUser) {
                        mysqli_stmt_bind_param(
                            $saveUser,
                            "si",
                            $passwordHash,
                            $existingUser["id_user"]
                        );
                    }
                } else {
                    $name = "Administrator Lumora";
                    $role = "admin";
                    $status = "aktif";

                    $saveUser = mysqli_prepare(
                        $conn,
                        "INSERT INTO users (nama, email, password, role, status_akun)
                         VALUES (?, ?, ?, ?, ?)"
                    );

                    if ($saveUser) {
                        mysqli_stmt_bind_param(
                            $saveUser,
                            "sssss",
                            $name,
                            $email,
                            $passwordHash,
                            $role,
                            $status
                        );
                    }
                }

                if (!$saveUser) {
                    error_log(mysqli_error($conn));
                    http_response_code(500);
                    $error = "Tidak dapat menyimpan akun admin.";
                } elseif (mysqli_stmt_execute($saveUser)) {
                    $message = "Password admin berhasil disimpan. Silakan login melalui halaman login.";
                    $_SESSION["admin_setup_token"] = bin2hex(random_bytes(32));
                    mysqli_stmt_close($saveUser);
                } else {
                    error_log(mysqli_stmt_error($saveUser));
                    http_response_code(500);
                    $error = "Gagal menyimpan akun admin.";
                    mysqli_stmt_close($saveUser);
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="../">
    <title>Pengaturan Akun Admin | Lumora</title>
</head>
<body>
    <main>
        <h1>Pengaturan Akun Admin Lumora</h1>
        <p>Email admin: <strong><?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?></strong></p>
        <p>Halaman ini hanya dapat digunakan dari komputer lokal.</p>

        <?php if ($message !== ""): ?>
            <p role="status"><?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?></p>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></p>
        <?php endif; ?>

        <form method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["admin_setup_token"], ENT_QUOTES, "UTF-8") ?>"
            >

            <label for="password">Buat password baru (minimal 12 karakter)</label>
            <input type="password" id="password" name="password" minlength="12" required>

            <label for="confirm_password">Konfirmasi password</label>
            <input type="password" id="confirm_password" name="confirm_password" minlength="12" required>

            <button type="submit">Simpan password admin</button>
        </form>

        <p><a href="auth/login.html">Kembali ke halaman login</a></p>
    </main>
</body>
</html>
