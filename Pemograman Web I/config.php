<?php
// Isi 4 data ini sesuai detail MySQL dari panel hosting free.je
$DB_HOST = "sqlXXX.free.je";      // Ganti dengan MySQL Hostname di panel hosting
$DB_NAME = "if0_XXXXXXX_futsal";  // Ganti dengan MySQL Database Name di panel hosting
$DB_USER = "if0_XXXXXXX";         // Ganti dengan MySQL Username di panel hosting
$DB_PASS = "PASSWORD_DATABASE";   // Ganti dengan MySQL Password di panel hosting

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["ok" => false, "error" => "Koneksi database gagal: " . $e->getMessage()]);
    exit;
}