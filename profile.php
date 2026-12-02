<?php
require_once __DIR__ . '/includes/view.php';

if (!is_logged_in()) {
<<<<<<< HEAD
    header('Location: login.php');
    exit;
}

$user_id = current_user_id();

$user = db_query(
    'SELECT id_user, nama_lengkap, email, no_hp,
            alamat_default, created_at
     FROM users
     WHERE id_user = ?
     LIMIT 1',
    [$user_id]
)->fetch();

if (!$user) {
    header('Location: login.php');
    exit;
}

$data = [
    'nama_lengkap' => $user['nama_lengkap'],
    'email' => $user['email'],
    'no_hp' => $user['no_hp'],
    'alamat' => $user['alamat_default'] ?? '',
    'created_at' => indo_date($user['created_at']),
    'initials' => user_initials(),
];

show_page('profile', $data, 'Profil Saya | CampRent', '', '');
?>
=======
    header('Location: login.php?redirect=profile.php');
    exit;
}

$userId  = current_user_id();
$profile = current_user_profile();
if (!$profile) {
    header('Location: logout.php');
    exit;
}

function short_indo_date($datetime)
{
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $time   = strtotime((string) $datetime);
    if ($time === false) {
        return '-';
    }
    return date('d', $time) . ' ' . $months[(int) date('n', $time) - 1] . ' ' . date('Y', $time);
}

$allowedTabs = ['profil', 'password', 'riwayat', 'pengembalian'];
$rawTab      = get_text('tab');
$tab         = in_array($rawTab, $allowedTabs, true) ? $rawTab : 'profil';
$mode        = ($tab === 'profil' && get_text('mode') === 'edit') ? 'edit' : 'view';
$error       = '';

$form = [
    'username'       => (string) ($profile['username'] ?? ''),
    'nama_lengkap'   => (string) ($profile['nama_lengkap'] ?? ''),
    'email'          => (string) ($profile['email'] ?? ''),
    'no_hp'          => (string) ($profile['no_hp'] ?? ''),
    'tanggal_lahir'  => (string) ($profile['tanggal_lahir'] ?? ''),
    'alamat_default' => (string) ($profile['alamat_default'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = (string) ($_POST['csrf'] ?? '');
    $action = (string) ($_POST['action'] ?? '');

    if (!csrf_valid($token)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } elseif ($action === 'save_profile') {
        $tab           = 'profil';
        $mode          = 'edit';
        $username      = trim((string) ($_POST['username'] ?? ''));
        $namaLengkap   = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $email         = trim((string) ($_POST['email'] ?? ''));
        $noHp          = trim((string) ($_POST['no_hp'] ?? ''));
        $tanggalLahir  = trim((string) ($_POST['tanggal_lahir'] ?? ''));
        $alamatDefault = trim((string) ($_POST['alamat_default'] ?? ''));

        $form = [
            'username'       => $username,
            'nama_lengkap'   => $namaLengkap,
            'email'          => $email,
            'no_hp'          => $noHp,
            'tanggal_lahir'  => $tanggalLahir,
            'alamat_default' => $alamatDefault,
        ];

        if ($username === '' || $namaLengkap === '' || $email === '' || $noHp === '') {
            $error = 'Username, Nama Lengkap, Email, dan Nomor WhatsApp wajib diisi.';
        } elseif (!preg_match('/^[a-zA-Z0-9._]{3,30}$/', $username)) {
            $error = 'Username harus 3–30 karakter (huruf, angka, titik, atau garis bawah).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        } elseif ($tanggalLahir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalLahir)) {
            $error = 'Format tanggal lahir tidak valid.';
        } else {
            $dup = db_query(
                'SELECT id_user, username, email FROM users WHERE (username = ? OR email = ?) AND id_user <> ? LIMIT 1',
                [$username, $email, $userId]
            )->fetch();

            if ($dup) {
                $error = (strcasecmp($dup['username'], $username) === 0)
                    ? 'Username sudah digunakan akun lain.'
                    : 'Email sudah terdaftar di akun lain.';
            }
        }

        if ($error === '') {
            $tglVal = ($tanggalLahir !== '') ? $tanggalLahir : null;

            db_query(
                'UPDATE users
                 SET username = ?, nama_lengkap = ?, email = ?, no_hp = ?, tanggal_lahir = ?, alamat_default = ?
                 WHERE id_user = ?',
                [$username, $namaLengkap, $email, $noHp, $tglVal, $alamatDefault, $userId]
            );

            $_SESSION['nama_lengkap'] = $namaLengkap;
            $_SESSION['username']     = $username;
            flash_set('Profil berhasil diperbarui.', 'ok');
            header('Location: profile.php');
            exit;
        }
    } elseif ($action === 'change_password') {
        $tab            = 'password';
        $currentPass    = (string) ($_POST['current_password'] ?? '');
        $newPass        = (string) ($_POST['new_password'] ?? '');
        $confirmNewPass = (string) ($_POST['confirm_password'] ?? '');

        $authRow      = db_query('SELECT password_hash FROM users WHERE id_user = ? LIMIT 1', [$userId])->fetch();
        $checkCurrent = hash('sha256', AUTH_SALT . $currentPass);

        if ($currentPass === '' || !$authRow || !hash_equals((string) $authRow['password_hash'], $checkCurrent)) {
            $error = 'Password saat ini salah atau belum diisi.';
        } elseif (strlen($newPass) < 6) {
            $error = 'Password baru minimal 6 karakter.';
        } elseif ($newPass !== $confirmNewPass) {
            $error = 'Konfirmasi password baru tidak cocok.';
        } else {
            $newHash = hash('sha256', AUTH_SALT . $newPass);
            db_query('UPDATE users SET password_hash = ? WHERE id_user = ?', [$newHash, $userId]);
            flash_set('Password berhasil diubah.', 'ok');
            header('Location: profile.php?tab=password');
            exit;
        }
    } elseif ($action === 'save_avatar') {
        $tab        = 'profil';
        $mode       = 'edit';
        $avatarMode = (string) ($_POST['avatar_choice'] ?? 'photo');

        if (isset($_FILES['avatar_file']) && (int) ($_FILES['avatar_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ((int) $_FILES['avatar_file']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Gagal mengunggah file foto profil.';
            } elseif ((int) $_FILES['avatar_file']['size'] > 1024 * 1024) {
                $error = 'Ukuran gambar maksimal 1 MB.';
            } else {
                $tmpName    = (string) $_FILES['avatar_file']['tmp_name'];
                $ext        = strtolower(pathinfo((string) $_FILES['avatar_file']['name'], PATHINFO_EXTENSION));
                $allowedExt = ['jpg', 'jpeg', 'png'];

                if (!in_array($ext, $allowedExt, true)) {
                    $error = 'Format gambar harus .JPG atau .PNG.';
                } else {
                    $uploadDir = __DIR__ . '/Images/avatars';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0775, true);
                    }
                    $fileName = 'avatar_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                    $destPath = $uploadDir . '/' . $fileName;

                    if (move_uploaded_file($tmpName, $destPath)) {
                        $newPath = 'Images/avatars/' . $fileName;
                        db_query('UPDATE users SET foto_profil = ? WHERE id_user = ?', [$newPath, $userId]);
                        flash_set('Foto profil berhasil diperbarui.', 'ok');
                        header('Location: profile.php?mode=edit');
                        exit;
                    } else {
                        $error = 'Tidak dapat menyimpan file ke server.';
                    }
                }
            }
        } elseif ($avatarMode === 'initials') {
            db_query('UPDATE users SET foto_profil = NULL WHERE id_user = ?', [$userId]);
            flash_set('Foto profil diubah ke inisial.', 'ok');
            header('Location: profile.php?mode=edit');
            exit;
        } else {
            header('Location: profile.php?mode=edit');
            exit;
        }
    } elseif ($action === 'confirm_return') {
        $tab      = 'pengembalian';
        $rentalId = (int) ($_POST['id_rental'] ?? 0);

        $rentalRow = db_query(
            'SELECT id_rental, kode_transaksi, tanggal_selesai_sewa, status_sewa
             FROM rentals
             WHERE id_rental = ? AND id_user = ?
             LIMIT 1',
            [$rentalId, $userId]
        )->fetch();

        if (!$rentalRow) {
            $error = 'Data penyewaan tidak ditemukan.';
        } elseif ($rentalRow['status_sewa'] === 'selesai' || $rentalRow['status_sewa'] === 'dibatalkan') {
            $error = 'Transaksi penyewaan ini sudah selesai atau dibatalkan.';
        } else {
            $itemsForFine = db_query(
                'SELECT qty, harga_per_hari FROM rental_items WHERE id_rental = ?',
                [$rentalId]
            )->fetchAll();

            $todayTs  = strtotime(date('Y-m-d'));
            $dueTs    = strtotime((string) $rentalRow['tanggal_selesai_sewa']);
            $lateDays = ($todayTs !== false && $dueTs !== false && $todayTs > $dueTs)
                ? (int) floor(($todayTs - $dueTs) / 86400)
                : 0;

            $totalDenda = 0;
            foreach ($itemsForFine as $it) {
                $totalDenda += $lateDays * (int) round((float) $it['harga_per_hari']) * max(1, (int) $it['qty']);
            }

            $existingReturn = db_query(
                'SELECT id_return FROM returns WHERE id_rental = ? LIMIT 1',
                [$rentalId]
            )->fetch();

            if ($existingReturn) {
                db_query(
                    'UPDATE returns
                     SET tanggal_kembali_aktual = NOW(), denda = ?, catatan_pengembalian = ?, status_retur = ?
                     WHERE id_rental = ?',
                    [$totalDenda, 'Pengajuan pengembalian mandiri (Datang ke Toko)', 'menunggu_pengecekan', $rentalId]
                );
            } else {
                db_query(
                    'INSERT INTO returns (id_rental, tanggal_kembali_aktual, kondisi_barang, denda, catatan_pengembalian, status_retur)
                     VALUES (?, NOW(), ?, ?, ?, ?)',
                    [$rentalId, 'baik', $totalDenda, 'Pengajuan pengembalian mandiri (Datang ke Toko)', 'menunggu_pengecekan']
                );
            }

            flash_set('Pengajuan pengembalian #' . $rentalRow['kode_transaksi'] . ' berhasil dikirim. Silakan datang ke toko.', 'ok');
            header('Location: profile.php?tab=riwayat&status=menunggu_pengembalian');
            exit;
        }
    }
}

/* ---------- Data Riwayat Sewa & Pengembalian Alat ---------- */
$allRentals = db_query(
    'SELECT r.*, ret.id_return, ret.status_retur
     FROM rentals r
     LEFT JOIN returns ret ON ret.id_rental = r.id_rental
     WHERE r.id_user = ? AND r.status_sewa <> ?
     ORDER BY r.created_at DESC, r.id_rental DESC',
    [$userId, 'dibatalkan']
)->fetchAll();

$todayDate = date('Y-m-d');
foreach ($allRentals as &$r) {
    if ($r['status_sewa'] === 'selesai' || ($r['status_retur'] ?? '') === 'selesai') {
        $r['ui_status']       = 'selesai';
        $r['ui_status_label'] = 'Selesai';
        $r['ui_badge_cls']    = 'rental-badge rental-badge--done';
        $r['can_return']      = false;
    } elseif (!empty($r['id_return']) || (string) $r['tanggal_selesai_sewa'] < $todayDate) {
        $r['ui_status']       = 'menunggu_pengembalian';
        $r['ui_status_label'] = 'Menunggu Pengembalian';
        $r['ui_badge_cls']    = 'rental-badge rental-badge--pending';
        $r['can_return']      = true;
    } else {
        $r['ui_status']       = 'sedang_disewa';
        $r['ui_status_label'] = 'Sedang Disewa';
        $r['ui_badge_cls']    = 'rental-badge rental-badge--active';
        $r['can_return']      = true;
    }
}
unset($r);

// Susun HTML Tab Riwayat Sewa
$allowedStatuses = ['semua', 'sedang_disewa', 'menunggu_pengembalian', 'selesai'];
$rawStatus       = get_text('status');
$statusFilter    = in_array($rawStatus, $allowedStatuses, true) ? $rawStatus : 'semua';

$riwayatListHtml = '';
if ($tab === 'riwayat') {
    $filteredRentals = [];
    foreach ($allRentals as $r) {
        if ($statusFilter === 'semua' || $r['ui_status'] === $statusFilter) {
            $filteredRentals[] = $r;
        }
    }

    if (count($filteredRentals) === 0) {
        $riwayatListHtml = '<div class="rental-empty">'
            . '<p class="rental-empty__title">Belum ada data penyewaan pada kategori ini.</p>'
            . '<p class="rental-empty__sub">Jelajahi perlengkapan outdoor CampRent dan mulai petualangan Anda.</p>'
            . '<a href="product.php" class="profile-btn profile-btn--primary">Lihat Katalog Alat</a>'
            . '</div>';
    } else {
        foreach ($filteredRentals as $r) {
            $rentalItems = db_query(
                'SELECT ri.qty, p.nama_produk, p.gambar_utama
                 FROM rental_items ri
                 JOIN products p ON p.id_product = ri.id_product
                 WHERE ri.id_rental = ?
                 ORDER BY ri.id_rental_item ASC',
                [(int) $r['id_rental']]
            )->fetchAll();

            $itemsHtml = '';
            foreach ($rentalItems as $item) {
                $itemsHtml .= '<div class="rental-item">'
                    . '<div class="rental-item__thumb"><img src="' . e(img_path($item['gambar_utama'])) . '" alt="' . e($item['nama_produk']) . '" /></div>'
                    . '<div class="rental-item__meta">'
                    . '<p class="rental-item__name">' . e($item['nama_produk']) . '</p>'
                    . '<p class="rental-item__qty">' . (int) $item['qty'] . ' unit</p>'
                    . '</div>'
                    . '</div>';
            }

            $actionBtnHtml = '';
            if ($r['can_return']) {
                $actionBtnHtml = '<a href="profile.php?tab=pengembalian&amp;id_rental=' . (int) $r['id_rental'] . '" class="profile-btn profile-btn--primary">Ajukan Pengembalian</a>';
            }

            $riwayatListHtml .= '<div id="rental-' . (int) $r['id_rental'] . '" class="rental-card">'
                . '<div class="rental-card__top">'
                . '<div>'
                . '<p class="rental-card__code">#' . e($r['kode_transaksi']) . '</p>'
                . '<p class="rental-card__dates">' . e(short_indo_date($r['tanggal_mulai_sewa'])) . ' &#8211; ' . e(short_indo_date($r['tanggal_selesai_sewa'])) . '</p>'
                . '</div>'
                . '<span class="' . e($r['ui_badge_cls']) . '">' . e($r['ui_status_label']) . '</span>'
                . '</div>'
                . '<div class="rental-card__items">' . $itemsHtml . '</div>'
                . '<div class="rental-card__bottom">'
                . '<div class="rental-card__total">'
                . '<span class="rental-card__total-label">Total sewa</span>'
                . '<span class="rental-card__total-val">' . e(rupiah($r['total_bayar'])) . '</span>'
                . '</div>'
                . $actionBtnHtml
                . '</div>'
                . '</div>';
        }
    }
}

// Susun Data Tab Pengembalian Alat
$hasReturnableRental = false;
$noReturnableRental  = true;
$selectedRentalId    = (int) ($_POST['id_rental'] ?? get_text('id_rental'));
$returnKodeHtml      = '';
$returnItemsHtml     = '';
$returnTotalDendaFmt = rupiah(0);
$returnCalcDate      = short_indo_date($todayDate);

if ($tab === 'pengembalian') {
    $returnableRentals = [];
    foreach ($allRentals as $r) {
        if ($r['can_return']) {
            $returnableRentals[] = $r;
        }
    }

    $selectedRental = null;
    foreach ($returnableRentals as $r) {
        if ((int) $r['id_rental'] === $selectedRentalId) {
            $selectedRental = $r;
            break;
        }
    }
    if (!$selectedRental && count($returnableRentals) > 0) {
        $selectedRental = $returnableRentals[0];
    }

    if ($selectedRental) {
        $hasReturnableRental = true;
        $noReturnableRental  = false;
        $selectedRentalId    = (int) $selectedRental['id_rental'];

        if (count($returnableRentals) > 1) {
            $opts = '';
            foreach ($returnableRentals as $opt) {
                $sel  = ((int) $opt['id_rental'] === $selectedRentalId) ? ' selected="selected"' : '';
                $opts .= '<option value="' . (int) $opt['id_rental'] . '"' . $sel . '>#' . e($opt['kode_transaksi']) . '</option>';
            }
            $returnKodeHtml = '<select id="return-rental-select" class="return-code-select" title="Pilih Kode Transaksi">' . $opts . '</select>';
        } else {
            $returnKodeHtml = '<span class="return-summary__code">#' . e($selectedRental['kode_transaksi']) . '</span>';
        }

        $todayTs  = strtotime($todayDate);
        $dueTs    = strtotime((string) $selectedRental['tanggal_selesai_sewa']);
        $lateDays = ($todayTs !== false && $dueTs !== false && $todayTs > $dueTs)
            ? (int) floor(($todayTs - $dueTs) / 86400)
            : 0;

        $startFmt = short_indo_date($selectedRental['tanggal_mulai_sewa']);
        $dueFmt   = short_indo_date($selectedRental['tanggal_selesai_sewa']);

        $selectedItems = db_query(
            'SELECT ri.qty, ri.harga_per_hari, p.nama_produk, p.gambar_utama
             FROM rental_items ri
             JOIN products p ON p.id_product = ri.id_product
             WHERE ri.id_rental = ?
             ORDER BY ri.id_rental_item ASC',
            [$selectedRentalId]
        )->fetchAll();

        $totalDenda = 0;
        foreach ($selectedItems as $it) {
            $dailyRate  = (int) round((float) $it['harga_per_hari']);
            $qty        = max(1, (int) $it['qty']);
            $itemDenda  = $lateDays * $dailyRate * $qty;
            $totalDenda += $itemDenda;

            $fineCls  = ($itemDenda > 0) ? 'return-fine__amount is-late' : 'return-fine__amount';
            $fineNote = ($lateDays > 0) ? ($lateDays . ' hari terlambat') : 'Tepat waktu';

            $returnItemsHtml .= '<div class="return-table__row">'
                . '<div class="return-item-cell">'
                . '<div class="rental-item__thumb"><img src="' . e(img_path($it['gambar_utama'])) . '" alt="' . e($it['nama_produk']) . '" /></div>'
                . '<div>'
                . '<p class="rental-item__name">' . e($it['nama_produk']) . '</p>'
                . '<p class="rental-item__qty">' . e(rupiah($dailyRate)) . ' / hari</p>'
                . '</div>'
                . '</div>'
                . '<div class="return-cell">' . e($startFmt) . '</div>'
                . '<div class="return-cell">' . e($dueFmt) . '</div>'
                . '<div class="return-cell">' . $qty . '</div>'
                . '<div class="return-fine">'
                . '<span class="' . $fineCls . '">' . e(rupiah($itemDenda)) . '</span>'
                . '<span class="return-fine__days">' . e($fineNote) . '</span>'
                . '</div>'
                . '</div>';
        }

        $returnTotalDendaFmt = rupiah($totalDenda);
    }
}

/* ---------- Data Profil & Avatar ---------- */
$freshProfile  = current_user_profile() ?: $profile;
$currentAvatar = avatar_path($freshProfile['foto_profil'] ?? '');
$initials      = user_initials();

$miniAvatarHtml = ($currentAvatar !== '')
    ? '<img src="' . e($currentAvatar) . '" alt="' . e($form['username']) . '" />'
    : '<span class="profile-avatar-initials">' . e($initials) . '</span>';

$bigAvatarHtml = ($currentAvatar !== '')
    ? '<img src="' . e($currentAvatar) . '" alt="' . e($form['nama_lengkap']) . '" />'
    : '<span class="profile-avatar-initials profile-avatar-initials--lg">' . e($initials) . '</span>';

$modalPhotoHtml = ($currentAvatar !== '')
    ? '<img src="' . e($currentAvatar) . '" alt="' . e($form['nama_lengkap']) . '" />'
    : '<span class="profile-avatar-icon profile-avatar-icon--lg"></span>';

$tglLahirDisplay = ($form['tanggal_lahir'] !== '') ? indo_date($form['tanggal_lahir']) : '-';

$alertHtml = '';
if ($error !== '') {
    $alertHtml = '<div class="profile-alert profile-alert--error">' . e($error) . '</div>';
}

$pageTitle = 'Profil Saya – CampRent';
if ($tab === 'password') {
    $pageTitle = 'Ubah Password – CampRent';
} elseif ($tab === 'riwayat') {
    $pageTitle = 'Riwayat Sewa – CampRent';
} elseif ($tab === 'pengembalian') {
    $pageTitle = 'Pengembalian Alat – CampRent';
}

show_page('profile', [
    'is_password_tab'         => ($tab === 'password'),
    'is_riwayat_tab'          => ($tab === 'riwayat'),
    'is_pengembalian_tab'     => ($tab === 'pengembalian'),
    'is_view_mode'            => ($tab === 'profil' && $mode === 'view'),
    'is_edit_mode'            => ($tab === 'profil' && $mode === 'edit'),
    'nav_profil_class'        => ($tab === 'profil') ? 'profile-subnav__item is-active' : 'profile-subnav__item',
    'nav_pass_class'          => ($tab === 'password') ? 'profile-subnav__item is-active' : 'profile-subnav__item',
    'nav_riwayat_class'       => ($tab === 'riwayat') ? 'profile-subnav__item is-active' : 'profile-subnav__item',
    'nav_pengembalian_class'  => ($tab === 'pengembalian') ? 'profile-subnav__item is-active' : 'profile-subnav__item',
    'filter_semua_cls'        => ($statusFilter === 'semua') ? 'rental-filter__item is-active' : 'rental-filter__item',
    'filter_disewa_cls'       => ($statusFilter === 'sedang_disewa') ? 'rental-filter__item is-active' : 'rental-filter__item',
    'filter_menunggu_cls'     => ($statusFilter === 'menunggu_pengembalian') ? 'rental-filter__item is-active' : 'rental-filter__item',
    'filter_selesai_cls'      => ($statusFilter === 'selesai') ? 'rental-filter__item is-active' : 'rental-filter__item',
    'riwayat_list_html'       => $riwayatListHtml,
    'is_pengembalian_empty'   => ($tab === 'pengembalian' && $noReturnableRental),
    'is_pengembalian_form'    => ($tab === 'pengembalian' && $hasReturnableRental),
    'selected_rental_id'      => (string) $selectedRentalId,
    'return_kode_html'        => $returnKodeHtml,
    'return_calc_date'        => $returnCalcDate,
    'return_items_html'       => $returnItemsHtml,
    'return_total_denda_fmt'  => $returnTotalDendaFmt,
    'mini_avatar_html'        => $miniAvatarHtml,
    'big_avatar_html'         => $bigAvatarHtml,
    'modal_photo_html'        => $modalPhotoHtml,
    'initials_selected_cls'   => ($currentAvatar === '') ? 'avatar-choice is-selected' : 'avatar-choice',
    'photo_selected_cls'      => ($currentAvatar !== '') ? 'avatar-choice is-selected' : 'avatar-choice',
    'avatar_choice_val'       => ($currentAvatar !== '') ? 'photo' : 'initials',
    'user_initials'           => $initials,
    'username'                => $form['username'],
    'nama_lengkap'            => $form['nama_lengkap'],
    'email'                   => $form['email'],
    'no_hp'                   => $form['no_hp'],
    'tanggal_lahir_display'   => $tglLahirDisplay,
    'tanggal_lahir_raw'       => $form['tanggal_lahir'],
    'alamat_display'          => ($form['alamat_default'] !== '') ? $form['alamat_default'] : '-',
    'alamat_raw'              => $form['alamat_default'],
    'alert_html'              => $alertHtml,
], $pageTitle, '', '');
>>>>>>> 4d41e69d6f3612051e08cab678722e5d98889cca
