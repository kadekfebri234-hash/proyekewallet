<?php
require_once __DIR__ . '/../config/config.php';

if (!isLoggedIn()) {
    jsonResponse(false, 'Anda belum login.', [], 401);
}

$user = getCurrentUser();
$pdo = getDBConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'unread_count':
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE id_user = ? AND is_read = 0");
        $stmt->execute([$user['id_user']]);
        $count = (int)$stmt->fetchColumn();
        jsonResponse(true, 'OK', ['count' => $count]);
        break;

    case 'mark_read':
        requireValidCSRF();
        $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id_user = ? AND is_read = 0")
            ->execute([$user['id_user']]);
        jsonResponse(true, 'Semua notifikasi ditandai sudah dibaca.');
        break;

    case 'list':
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id_user = ? ORDER BY created_at DESC LIMIT 20");
        $stmt->execute([$user['id_user']]);
        jsonResponse(true, 'OK', ['notifications' => $stmt->fetchAll()]);
        break;

    default:
        jsonResponse(false, 'Action tidak dikenali.', [], 400);
}