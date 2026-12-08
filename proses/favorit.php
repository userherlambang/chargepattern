<?php
/**
 * Proses Manajemen Favorit SPKLU (AJAX & POST)
 */

require_once dirname(__DIR__) . '/config/koneksi.php';

$token = cp_get_user_token();
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$stationId = (int)($_POST['station_id'] ?? $_GET['station_id'] ?? 0);

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
    || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false)
    || ($action === 'toggle');

if ($stationId <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'ID stasiun tidak valid']);
        exit;
    }
    header('Location: ' . BASE_URL . '/favorit.php');
    exit;
}

if ($action === 'toggle') {
    $stmtChk = $conn->prepare("SELECT id FROM favorit WHERE user_token = ? AND station_id = ?");
    $stmtChk->bind_param('si', $token, $stationId);
    $stmtChk->execute();
    $exists = $stmtChk->get_result()->fetch_assoc();
    $stmtChk->close();

    if ($exists) {
        $stmtDel = $conn->prepare("DELETE FROM favorit WHERE user_token = ? AND station_id = ?");
        $stmtDel->bind_param('si', $token, $stationId);
        $stmtDel->execute();
        $stmtDel->close();
        $favorited = false;
    } else {
        $stmtIns = $conn->prepare("INSERT IGNORE INTO favorit (user_token, station_id) VALUES (?, ?)");
        $stmtIns->bind_param('si', $token, $stationId);
        $stmtIns->execute();
        $stmtIns->close();
        $favorited = true;
    }

    $stmtCnt = $conn->prepare("SELECT COUNT(*) AS cnt FROM favorit WHERE user_token = ?");
    $stmtCnt->bind_param('s', $token);
    $stmtCnt->execute();
    $totalFav = (int)$stmtCnt->get_result()->fetch_assoc()['cnt'];
    $stmtCnt->close();

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => true,
        'favorited' => $favorited,
        'total_favorit' => $totalFav,
    ]);
    exit;
}

if ($action === 'remove') {
    $stmtDel = $conn->prepare("DELETE FROM favorit WHERE user_token = ? AND station_id = ?");
    $stmtDel->bind_param('si', $token, $stationId);
    $stmtDel->execute();
    $stmtDel->close();
} elseif ($action === 'note') {
    $catatan = trim((string)($_POST['catatan'] ?? ''));
    $stmtUpd = $conn->prepare("UPDATE favorit SET catatan = ? WHERE user_token = ? AND station_id = ?");
    $stmtUpd->bind_param('ssi', $catatan, $token, $stationId);
    $stmtUpd->execute();
    $stmtUpd->close();
}

$redirect = $_POST['redirect'] ?? (BASE_URL . '/favorit.php');
header('Location: ' . $redirect);
exit;
