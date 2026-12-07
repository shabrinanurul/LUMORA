<?php

session_start();

require_once __DIR__ . "/koneksi.php";

function redirectToLogin($error, $redirect = "", $idKarya = "", $role = "")
{
    $params = ["error" => $error];

    if (
        $redirect === "detail_karya.php" &&
        ctype_digit((string) $idKarya) &&
        (int) $idKarya > 0
    ) {
        $params["redirect"] = $redirect;
        $params["id"] = $idKarya;
    }

    if (in_array($role, ["public", "artist", "admin"], true)) {
        $params["role"] = $role;
    }

    header("Location: login.html?" . http_build_query($params), true, 303);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit;
}

$rawEmail = $_POST["email"] ?? "";
$password = $_POST["password"] ?? "";
$role = $_POST["role"] ?? "";
$redirect = $_POST["redirect"] ?? "";
$idKarya = $_POST["id_karya"] ?? "";

if (
    !is_string($rawEmail) ||
    !is_string($password) ||
    !is_string($role)
) {
    redirectToLogin("required");
}

$email = trim($rawEmail);
$role = trim($role);
$redirect = is_string($redirect) ? $redirect : "";
$idKarya = is_string($idKarya) ? $idKarya : "";

if ($redirect === "detail_karya.html") {
    $redirect = "detail_karya.php";
}

if ($email === "" || $password === "" || $role === "") {
    redirectToLogin("required", $redirect, $idKarya, $role);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectToLogin("invalid_email", $redirect, $idKarya, $role);
}

if (!in_array($role, ["public", "artist", "admin"], true)) {
    redirectToLogin("invalid_role", $redirect, $idKarya);
}

try {
    $query = mysqli_prepare(
        $conn,
        "SELECT id_user, nama, email, password, role, status_akun
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    if (!$query) {
        error_log("Login query prepare failed: " . mysqli_error($conn));
        mysqli_close($conn);
        redirectToLogin("system", $redirect, $idKarya, $role);
    }

    mysqli_stmt_bind_param($query, "s", $email);
    if (!mysqli_stmt_execute($query)) {
        error_log("Login query execute failed: " . mysqli_stmt_error($query));
        mysqli_stmt_close($query);
        mysqli_close($conn);
        redirectToLogin("system", $redirect, $idKarya, $role);
    }

    $result = mysqli_stmt_get_result($query);
    if (!$result) {
        error_log("Login query result could not be retrieved: " . mysqli_error($conn));
        mysqli_stmt_close($query);
        mysqli_close($conn);
        redirectToLogin("system", $redirect, $idKarya, $role);
    }

    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($query);
} catch (mysqli_sql_exception $exception) {
    error_log("Login query failed: " . $exception->getMessage());
    mysqli_close($conn);
    redirectToLogin("system", $redirect, $idKarya, $role);
}

mysqli_close($conn);

if (
    !$user ||
    !password_verify($password, $user["password"]) ||
    $role !== $user["role"] ||
    $user["status_akun"] !== "aktif"
) {
    redirectToLogin("credentials", $redirect, $idKarya, $role);
}

session_regenerate_id(true);

$_SESSION["id_user"] = $user["id_user"];
$_SESSION["nama"] = $user["nama"];
$_SESSION["email"] = $user["email"];
$_SESSION["role"] = $user["role"];

if ($user["role"] === "public") {
    if (
        $redirect === "detail_karya.php" &&
        ctype_digit((string) $idKarya) &&
        (int) $idKarya > 0
    ) {
        $destination = "detail_karya.php?id=" . urlencode($idKarya);
    } else {
        $destination = "beranda.html";
    }
} elseif ($user["role"] === "artist") {
    $destination = "dashboard_artist.php";
} else {
    $destination = "dashboard_admin.php";
}

header("Location: " . $destination);
exit;

?>
