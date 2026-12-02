<?php
// notification_action.php - JSON endpoint for fetching and marking notifications read
require_once __DIR__ . '/includes/helpers.php';

header('Content-Type: application/json; charset=UTF-8');

function notif_json_reply($ok, $message = '', $extra = [], $status = 200)
{
    http_response_code($status);
    echo json_encode(array_merge([
        'ok'      => $ok,
        'message' => $message,
    ], $extra));
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$userId = current_user_id();

if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? 'list');
    if ($action !== 'list') {
        notif_json_reply(false, 'Aksi tidak dikenal.', [], 400);
    }

    notif_json_reply(true, 'OK', [
        'unreadCount'   => unread_notifications_count($userId),
        'notifications' => get_user_notifications($userId, 20),
    ]);
}

if ($method !== 'POST') {
    notif_json_reply(false, 'Method not allowed.', [], 405);
}

$token = (string) ($_POST['csrf'] ?? '');
if (!csrf_valid($token)) {
    notif_json_reply(false, 'Sesi berakhir. Silakan muat ulang halaman.', [], 403);
}

$action = (string) ($_POST['action'] ?? '');

if ($action === 'mark_read') {
    $notifId = (int) ($_POST['id_notification'] ?? 0);
    $updated = mark_notification_read($userId, $notifId);
    if (!$updated) {
        notif_json_reply(false, 'Notifikasi tidak ditemukan.', [], 404);
    }

    notif_json_reply(true, 'Notifikasi ditandai sudah dibaca.', [
        'unreadCount'   => unread_notifications_count($userId),
        'notifications' => get_user_notifications($userId, 20),
    ]);
}

if ($action === 'mark_all_read') {
    mark_all_notifications_read($userId);

    notif_json_reply(true, 'Semua notifikasi ditandai sudah dibaca.', [
        'unreadCount'   => unread_notifications_count($userId),
        'notifications' => get_user_notifications($userId, 20),
    ]);
}

if ($action === 'list') {
    notif_json_reply(true, 'OK', [
        'unreadCount'   => unread_notifications_count($userId),
        'notifications' => get_user_notifications($userId, 20),
    ]);
}

notif_json_reply(false, 'Aksi tidak dikenal.', [], 400);
