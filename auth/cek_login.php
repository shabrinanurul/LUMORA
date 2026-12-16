
<?php

session_start();

// Ambil ID karya dari URL
$id_karya = $_GET["id"] ?? "";

if (!ctype_digit((string)$id_karya) || (int)$id_karya < 1) {
    die("ID karya tidak valid.");
}

// Jika belum login, arahkan ke login
if (!isset($_SESSION["id_user"])) {

    header(
        "Location: login.html?redirect=detail_karya.php&id=" .
        urlencode($id_karya)
    );

    exit;
}

// Jika login sebagai public, buka detail karya
if ($_SESSION["role"] === "public") {

    header(
        "Location: ../detail_karya.php?id=" .
        urlencode($id_karya)
    );

    exit;
}

// Jika bukan public, arahkan sesuai role
if ($_SESSION["role"] === "artist") {
    header("Location: ../artist/dashboard_artist.php");
    exit;
}

if ($_SESSION["role"] === "admin") {
    header("Location: ../admin/dashboard_admin.php");
    exit;
}

header("Location: ../index.html");
exit;

?>
