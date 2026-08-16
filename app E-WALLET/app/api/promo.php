<?php
require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn()) jsonResponse(false, 'Anda belum login.', [], 401);

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    "SELECT * FROM promo WHERE status = 'aktif' AND (tanggal_berakhir IS NULL OR tanggal_berakhir >= CURDATE())
     ORDER BY created_at DESC"
);
$stmt->execute();
$promo = $stmt->fetchAll();

jsonResponse(true, 'OK', ['promo' => $promo]);