<?php
require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn()) jsonResponse(false, 'Anda belum login.', [], 401);

$user = getCurrentUser();
$pdo  = getDBConnection();

$filter = $_GET['filter'] ?? 'semua';
$cari   = clean($_GET['cari'] ?? '');
$limit  = min((int)($_GET['limit'] ?? 20), 100);

$where = "WHERE id_user = ?";
$params = [$user['id_user']];

if ($filter === 'hari') {
    $where .= " AND DATE(created_at) = CURDATE()";
} elseif ($filter === 'minggu') {
    $where .= " AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($filter === 'bulan') {
    $where .= " AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
}

if (!empty($cari)) {
    $where .= " AND (keterangan LIKE ? OR kode_transaksi LIKE ?)";
    $params[] = '%' . $cari . '%';
    $params[] = '%' . $cari . '%';
}

$stmt = $pdo->prepare("SELECT * FROM transactions $where ORDER BY created_at DESC LIMIT $limit");
$stmt->execute($params);
$transaksi = $stmt->fetchAll();

foreach ($transaksi as &$t) {
    $t['nominal_format'] = formatRupiah($t['nominal']);
    $t['tanggal_format'] = formatTanggal($t['created_at']);
}

jsonResponse(true, 'OK', ['transaksi' => $transaksi]);