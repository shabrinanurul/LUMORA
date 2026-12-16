<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/config/koneksi.php";

function kirimErrorPublik($pesan, $status)
{
    http_response_code($status);
    echo json_encode(["error" => $pesan], JSON_UNESCAPED_UNICODE);
    exit;
}

$limit = null;
if (isset($_GET["limit"])) {
    $limit = filter_var($_GET["limit"], FILTER_VALIDATE_INT);

    if ($limit === false || $limit < 1 || $limit > 100) {
        kirimErrorPublik("Batas jumlah karya tidak valid.", 400);
    }
}

$sql = "
    SELECT
        ks.id_karya,
        ks.judul,
        ks.catatan_kurator,
        ks.gambar,
        ks.tahun_pembuatan,
        ks.media_bahan,
        ks.dimensi_fisik,
        u.nama AS nama_seniman,
        k.nama_kategori
    FROM karya_seni ks
    JOIN users u ON ks.id_user = u.id_user
    JOIN kategori k ON ks.id_kategori = k.id_kategori
    WHERE ks.status_moderasi = 'approved'
      AND ks.deleted_at IS NULL
    ORDER BY COALESCE(ks.updated_at, ks.tanggal_upload) DESC,
             ks.tanggal_upload DESC
";

if ($limit !== null) {
    $sql .= " LIMIT ?";
}

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    error_log(mysqli_error($conn));
    kirimErrorPublik("Karya publik tidak dapat dimuat.", 500);
}

if ($limit !== null) {
    mysqli_stmt_bind_param($stmt, "i", $limit);
}

if (!mysqli_stmt_execute($stmt)) {
    error_log(mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    kirimErrorPublik("Karya publik tidak dapat dimuat.", 500);
}

$result = mysqli_stmt_get_result($stmt);
$karya = [];

while ($row = mysqli_fetch_assoc($result)) {
    $row["id_karya"] = (int) $row["id_karya"];
    $karya[] = $row;
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

echo json_encode(
    $karya,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
