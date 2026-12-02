<?php
/**
 * CampRent - In-app notification helpers.
 * Handles schema initialization, product/checkout triggers, read/unread state, and formatting.
 */

function ensure_notifications_schema()
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;

    db_query(
        'CREATE TABLE IF NOT EXISTS notifications (
            id_notification int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            id_user int(10) UNSIGNED DEFAULT NULL,
            type enum(\'checkout\',\'new_product\',\'info\') NOT NULL DEFAULT \'info\',
            reference_id int(10) UNSIGNED DEFAULT NULL,
            title varchar(150) NOT NULL,
            message text NOT NULL,
            link_url varchar(255) NOT NULL,
            is_read tinyint(1) NOT NULL DEFAULT 0,
            created_at timestamp NULL DEFAULT current_timestamp(),
            PRIMARY KEY (id_notification),
            KEY idx_notifications_user_created (id_user, created_at),
            KEY idx_notifications_type_ref (type, reference_id),
            CONSTRAINT fk_notifications_user FOREIGN KEY (id_user)
                REFERENCES users (id_user) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    db_query(
        'CREATE TABLE IF NOT EXISTS notification_reads (
            id_notification int(10) UNSIGNED NOT NULL,
            id_user int(10) UNSIGNED NOT NULL,
            read_at timestamp NULL DEFAULT current_timestamp(),
            PRIMARY KEY (id_notification, id_user),
            KEY idx_notification_reads_user (id_user),
            CONSTRAINT fk_notification_reads_notif FOREIGN KEY (id_notification)
                REFERENCES notifications (id_notification) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_notification_reads_user FOREIGN KEY (id_user)
                REFERENCES users (id_user) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    db_query(
        'CREATE TABLE IF NOT EXISTS notification_state (
            state_key varchar(50) NOT NULL,
            state_value varchar(100) NOT NULL,
            PRIMARY KEY (state_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    sync_new_product_notifications();
}

/**
 * Inserts an in-app notification. Broadcast notifications ($idUser === null) with a
 * reference_id are deduplicated so the same product never triggers twice.
 */
function create_notification($idUser, $type, $title, $message, $linkUrl, $referenceId = null)
{
    if ($idUser === null && $referenceId !== null) {
        $exists = db_query(
            'SELECT id_notification FROM notifications
             WHERE id_user IS NULL AND type = ? AND reference_id = ?
             LIMIT 1',
            [$type, (int) $referenceId]
        )->fetchColumn();

        if ($exists) {
            return (int) $exists;
        }
    }

    global $pdo;
    db_query(
        'INSERT INTO notifications (id_user, type, reference_id, title, message, link_url, is_read)
         VALUES (?, ?, ?, ?, ?, ?, 0)',
        [
            $idUser !== null ? (int) $idUser : null,
            $type,
            $referenceId !== null ? (int) $referenceId : null,
            $title,
            $message,
            $linkUrl,
        ]
    );

    return (int) $pdo->lastInsertId();
}

/**
 * Creates a user-specific notification when a checkout is completed.
 */
function notify_checkout_success($idUser, $idRental, $kodeTransaksi, $totalBayar)
{
    $idUser   = (int) $idUser;
    $idRental = (int) $idRental;
    if ($idUser <= 0 || $idRental <= 0) {
        return 0;
    }

    $title   = 'Checkout Berhasil #' . $kodeTransaksi;
    $message = 'Pembayaran QRIS sebesar ' . rupiah($totalBayar)
        . ' telah dikonfirmasi. Pesanan kamu sedang menunggu verifikasi tim CampRent.';
    $linkUrl = 'profile.php?tab=riwayat&highlight=' . $idRental . '#rental-' . $idRental;

    return create_notification($idUser, 'checkout', $title, $message, $linkUrl, $idRental);
}

/**
 * Creates a user-specific notification when a return request is rejected by admin.
 */
function notify_return_rejected($idUser, $idRental, $kodeTransaksi)
{
    ensure_notifications_schema();

    $idUser   = (int) $idUser;
    $idRental = (int) $idRental;
    if ($idUser <= 0 || $idRental <= 0) {
        return 0;
    }

    $title   = 'Pengembalian Ditolak #' . $kodeTransaksi;
    $message = 'Pengajuan pengembalian untuk transaksi ' . $kodeTransaksi
        . ' ditolak oleh admin. Silakan datang ke toko CampRent untuk pengecekan alat lalu ajukan ulang.';
    $linkUrl = 'profile.php?tab=riwayat&highlight=' . $idRental . '#rental-' . $idRental;

    return create_notification($idUser, 'info', $title, $message, $linkUrl, $idRental);
}

/**
 * Creates a broadcast notification when a new product becomes available.
 */
function notify_new_product($product)
{
    $idProduct = (int) ($product['id_product'] ?? 0);
    if ($idProduct <= 0) {
        return 0;
    }

    $namaProduk = (string) ($product['nama_produk'] ?? 'Produk Baru');
    $brand      = (string) ($product['brand'] ?? 'CampRent');
    $kategori   = (string) ($product['nama_kategori'] ?? 'Perlengkapan Camping');
    $harga      = (float) ($product['harga_per_hari'] ?? 0);

    $title   = 'Produk Baru Tersedia: ' . $namaProduk;
    $message = $brand . ' (' . $kategori . ') kini siap disewa mulai ' . rupiah($harga) . '/hari.';
    $linkUrl = 'product.php?highlight=' . $idProduct . '#product-' . $idProduct;

    return create_notification(null, 'new_product', $title, $message, $linkUrl, $idProduct);
}

/**
 * Detects newly added products in the products table and creates broadcast notifications.
 */
function sync_new_product_notifications()
{
    $state = db_query(
        'SELECT state_value FROM notification_state WHERE state_key = ? LIMIT 1',
        ['last_product_id']
    )->fetch();

    if (!$state) {
        $maxId = (int) db_query('SELECT COALESCE(MAX(id_product), 0) FROM products')->fetchColumn();
        $existingNewCount = (int) db_query(
            'SELECT COUNT(*) FROM notifications WHERE type = ?',
            ['new_product']
        )->fetchColumn();

        if ($existingNewCount === 0 && $maxId > 0) {
            $initialNewProducts = db_query(
                'SELECT p.id_product, p.nama_produk, p.brand, p.harga_per_hari, c.nama_kategori
                 FROM products p
                 JOIN categories c ON c.id_category = p.id_category
                 WHERE p.badge = ?
                 ORDER BY p.id_product ASC',
                ['New']
            )->fetchAll();

            foreach ($initialNewProducts as $prod) {
                notify_new_product($prod);
            }
        }

        db_query(
            'INSERT IGNORE INTO notification_state (state_key, state_value) VALUES (?, ?)',
            ['last_product_id', (string) $maxId]
        );
        return;
    }

    $lastProductId = (int) $state['state_value'];
    $newProducts = db_query(
        'SELECT p.id_product, p.nama_produk, p.brand, p.harga_per_hari, c.nama_kategori
         FROM products p
         JOIN categories c ON c.id_category = p.id_category
         WHERE p.id_product > ?
         ORDER BY p.id_product ASC',
        [$lastProductId]
    )->fetchAll();

    if (count($newProducts) === 0) {
        return;
    }

    $highestId = $lastProductId;
    foreach ($newProducts as $prod) {
        notify_new_product($prod);
        $pid = (int) $prod['id_product'];
        if ($pid > $highestId) {
            $highestId = $pid;
        }
    }

    db_query(
        'UPDATE notification_state SET state_value = ? WHERE state_key = ?',
        [(string) $highestId, 'last_product_id']
    );
}

function format_notification_time($ageSeconds, $createdAt)
{
    $age = max(0, (int) $ageSeconds);
    if ($age < 60) {
        return 'Baru saja';
    }
    if ($age < 3600) {
        return (int) floor($age / 60) . ' menit lalu';
    }
    if ($age < 21600) {
        return (int) floor($age / 3600) . ' jam lalu';
    }
    if ($age < 86400) {
        return 'Hari ini';
    }
    if ($age < 172800) {
        return '1 hari lalu';
    }
    if ($age < 604800) {
        return (int) floor($age / 86400) . ' hari lalu';
    }
    return indo_date($createdAt);
}

function get_guest_read_notification_ids()
{
    if (!isset($_SESSION['guest_read_notifications']) || !is_array($_SESSION['guest_read_notifications'])) {
        $_SESSION['guest_read_notifications'] = [];
    }
    return array_map('intval', $_SESSION['guest_read_notifications']);
}

function get_user_notifications($userId, $limit = 20)
{
    ensure_notifications_schema();

    $userId = (int) $userId;
    $limit  = max(1, min(50, (int) $limit));

    if ($userId > 0) {
        $rows = db_query(
            'SELECT n.id_notification, n.type, n.reference_id, n.title, n.message, n.link_url, n.created_at,
                    TIMESTAMPDIFF(SECOND, n.created_at, NOW()) AS age_seconds,
                    CASE
                        WHEN n.id_user IS NOT NULL THEN n.is_read
                        WHEN nr.id_notification IS NOT NULL THEN 1
                        ELSE 0
                    END AS resolved_read
             FROM notifications n
             LEFT JOIN notification_reads nr
               ON nr.id_notification = n.id_notification AND nr.id_user = ?
             WHERE n.id_user = ? OR n.id_user IS NULL
             ORDER BY n.created_at DESC, n.id_notification DESC
             LIMIT ' . $limit,
            [$userId, $userId]
        )->fetchAll();
    } else {
        $rows = db_query(
            'SELECT n.id_notification, n.type, n.reference_id, n.title, n.message, n.link_url, n.created_at,
                    TIMESTAMPDIFF(SECOND, n.created_at, NOW()) AS age_seconds,
                    0 AS resolved_read
             FROM notifications n
             WHERE n.id_user IS NULL
             ORDER BY n.created_at DESC, n.id_notification DESC
             LIMIT ' . $limit
        )->fetchAll();
    }

    $guestReadIds = ($userId <= 0) ? get_guest_read_notification_ids() : [];
    $items = [];

    foreach ($rows as $row) {
        $id     = (int) $row['id_notification'];
        $isRead = ($userId > 0)
            ? ((int) $row['resolved_read'] === 1)
            : in_array($id, $guestReadIds, true);

        $items[] = [
            'id_notification' => $id,
            'type'            => (string) $row['type'],
            'title'           => (string) $row['title'],
            'message'         => (string) $row['message'],
            'link_url'        => (string) $row['link_url'],
            'is_read'         => $isRead,
            'is_unread'       => !$isRead,
            'is_unread_flag'  => $isRead ? '0' : '1',
            'time_label'      => format_notification_time($row['age_seconds'], $row['created_at']),
            'created_at'      => (string) $row['created_at'],
        ];
    }

    return $items;
}

function unread_notifications_count($userId)
{
    ensure_notifications_schema();

    $userId = (int) $userId;
    if ($userId > 0) {
        $sql = 'SELECT COUNT(*)
                FROM notifications n
                LEFT JOIN notification_reads nr
                  ON nr.id_notification = n.id_notification AND nr.id_user = ?
                WHERE (n.id_user = ? AND n.is_read = 0)
                   OR (n.id_user IS NULL AND nr.id_notification IS NULL)';
        return (int) db_query($sql, [$userId, $userId])->fetchColumn();
    }

    $broadcastIds = db_query(
        'SELECT id_notification FROM notifications WHERE id_user IS NULL'
    )->fetchAll(PDO::FETCH_COLUMN);

    if (count($broadcastIds) === 0) {
        return 0;
    }

    $guestReadIds = get_guest_read_notification_ids();
    $unread = 0;
    foreach ($broadcastIds as $bid) {
        if (!in_array((int) $bid, $guestReadIds, true)) {
            $unread++;
        }
    }
    return $unread;
}

function mark_notification_read($userId, $notificationId)
{
    ensure_notifications_schema();

    $userId         = (int) $userId;
    $notificationId = (int) $notificationId;
    if ($notificationId <= 0) {
        return false;
    }

    $row = db_query(
        'SELECT id_notification, id_user FROM notifications WHERE id_notification = ? LIMIT 1',
        [$notificationId]
    )->fetch();

    if (!$row) {
        return false;
    }

    if ($row['id_user'] !== null) {
        if ($userId <= 0 || (int) $row['id_user'] !== $userId) {
            return false;
        }
        db_query(
            'UPDATE notifications SET is_read = 1 WHERE id_notification = ? AND id_user = ?',
            [$notificationId, $userId]
        );
        return true;
    }

    if ($userId > 0) {
        db_query(
            'INSERT IGNORE INTO notification_reads (id_notification, id_user) VALUES (?, ?)',
            [$notificationId, $userId]
        );
    } else {
        $readIds = get_guest_read_notification_ids();
        if (!in_array($notificationId, $readIds, true)) {
            $readIds[] = $notificationId;
            $_SESSION['guest_read_notifications'] = $readIds;
        }
    }

    return true;
}

function mark_all_notifications_read($userId)
{
    ensure_notifications_schema();

    $userId = (int) $userId;
    if ($userId > 0) {
        db_query(
            'UPDATE notifications SET is_read = 1 WHERE id_user = ? AND is_read = 0',
            [$userId]
        );
        db_query(
            'INSERT IGNORE INTO notification_reads (id_notification, id_user)
             SELECT id_notification, ? FROM notifications WHERE id_user IS NULL',
            [$userId]
        );
        return;
    }

    $broadcastIds = db_query(
        'SELECT id_notification FROM notifications WHERE id_user IS NULL'
    )->fetchAll(PDO::FETCH_COLUMN);

    $_SESSION['guest_read_notifications'] = array_map('intval', $broadcastIds);
}
