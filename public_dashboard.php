<?php
session_start();

if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "public") {
    header("Location: login.html");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Public | Artiva</title>
</head>
<body>

    <h1>Selamat Datang di Lumora</h1>

    <p>
        Halo, <?php echo htmlspecialchars($_SESSION["nama"]); ?>!
    </p>

    <p>Anda login sebagai Public.</p>

    <a href="logout.php">Logout</a>

</body>
</html>
