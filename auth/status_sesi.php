<?php

session_start();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, private");

echo json_encode([
    "authenticated" => isset($_SESSION["id_user"])
]);
