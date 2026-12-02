<?php
require_once __DIR__ . '/includes/view.php';

if (!is_logged_in()) {
    header('Location: login.php?redirect=profile.php');
    exit;
}

$userId  = current_user_id();
$profile = current_user_profile();
if (!$profile) {
    header('Location: logout.php');
    exit;
}

$isAdmin    = (($profile['role'] ?? 'customer') === 'admin');
$isCustomer = !$isAdmin;

$allowedTabs = $isAdmin
    ? ['profil', 'password', 'produk', 'konfirmasi']
    : ['profil', 'password', 'riwayat', 'pengembalian'];

$tab  = $_GET['tab'] ?? 'profil';
$mode = $_GET['mode'] ?? 'view';

if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'profil';
}
if ($tab !== 'profil' && $tab !== 'produk') {
    $mode = 'view';
}
if ($tab === 'produk' && !in_array($mode, ['view', 'add', 'edit'], true)) {
    $mode = 'view';
}
if ($tab === 'profil' && $mode !== 'edit') {
    $mode = 'view';
}

$errors  = [];
$success = '';

if (!empty($_GET['return_ok'])) {
    $success = 'Pengajuan pengembalian berhasil dikirim. Silakan datang ke toko CampRent untuk pengecekan alat.';
}
if (!empty($_GET['prod_added'])) {
    $success = 'Produk baru berhasil ditambahkan ke katalog CampRent.';
}
if (!empty($_GET['prod_updated'])) {
    $success = 'Perubahan data produk berhasil disimpan.';
}
if (!empty($_GET['prod_deleted'])) {
    $success = 'Produk berhasil dihapus dari katalog.';
}

$form = [
    'username'       => $profile['username'] ?? '',
    'nama_lengkap'   => $profile['nama_lengkap'] ?? '',
    'email'          => $profile['email'] ?? '',
    'no_hp'          => $profile['no_hp'] ?? '',
    'tanggal_lahir'  => $profile['tanggal_lahir'] ?? '',
    'alamat_default' => $profile['alamat_default'] ?? '',
];

$prodForm = [
    'nama_produk'      => '',
    'id_category'      => '',
    'brand'            => '',
    'kapasitas_ukuran' => '',
    'harga_per_hari'   => '',
    'badge'            => 'None',
    'nama_warna'       => '',
    'stok_awal'        => '1',
    'deskripsi'        => '',
];

function make_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $init  = '';
    foreach ($parts as $p) {
        if ($p !== '') {
            $init .= strtoupper(substr($p, 0, 1));
        }
        if (strlen($init) >= 2) {
            break;
        }
    }
    return $init !== '' ? $init : 'CR';
}

function format_tanggal_indo(?string $ymd): string
{
    if (!$ymd) {
        return '-';
    }
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $parts = explode('-', substr($ymd, 0, 10));
    if (count($parts) !== 3) {
        return $ymd;
    }
    $y = (int) $parts[0];
    $m = (int) $parts[1];
    $d = (int) $parts[2];
    if ($y <= 0 || !isset($months[$m])) {
        return $ymd;
    }
    return $d . ' ' . $months[$m] . ' ' . $y;
}

function handle_product_image_upload(array $fileInput, array &$errors): ?string
{
    if (empty($fileInput) || ($fileInput['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($fileInput['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal mengunggah foto produk.';
        return null;
    }
    if ($fileInput['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Ukuran foto produk maksimal 2 MB.';
        return null;
    }

    $ext = strtolower(pathinfo($fileInput['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'svg'];
    if (!in_array($ext, $allowedExt, true)) {
        $errors[] = 'Format foto produk harus .JPG, .PNG, atau .SVG.';
        return null;
    }

    $uploadDir = __DIR__ . '/Images/products';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $safeName = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $uploadDir . '/' . $safeName;
    if (!move_uploaded_file($fileInput['tmp_name'], $destPath)) {
        $errors[] = 'Gagal menyimpan file gambar produk ke server.';
        return null;
    }

    return 'Images/products/' . $safeName;
}

// =========================================================
// PROSES POST (Customer & Admin)
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token  = (string) ($_POST['csrf'] ?? '');
    $action = (string) ($_POST['action'] ?? '');

    if (!csrf_valid($token)) {
        $errors[] = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } elseif ($action === 'save_profile') {
        $tab  = 'profil';
        $mode = 'edit';

        $form['username']       = trim($_POST['username'] ?? '');
        $form['nama_lengkap']   = trim($_POST['nama_lengkap'] ?? '');
        $form['email']          = trim($_POST['email'] ?? '');
        $form['no_hp']          = trim($_POST['no_hp'] ?? '');
        $form['tanggal_lahir']  = trim($_POST['tanggal_lahir'] ?? '');
        $form['alamat_default'] = trim($_POST['alamat_default'] ?? '');

        if ($form['username'] === '') {
            $errors[] = 'Username wajib diisi.';
        }
        if ($form['nama_lengkap'] === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }
        if ($form['email'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($form['no_hp'] === '') {
            $errors[] = 'Nomor WhatsApp wajib diisi.';
        }
        if ($form['tanggal_lahir'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['tanggal_lahir'])) {
            $errors[] = 'Format tanggal lahir tidak valid.';
        }

        if (!$errors) {
            $dup = db_query(
                'SELECT id_user FROM users WHERE (email = ? OR username = ?) AND id_user <> ? LIMIT 1',
                [$form['email'], $form['username'], $userId]
            )->fetch();
            if ($dup) {
                $errors[] = 'Username atau email sudah digunakan akun lain.';
            }
        }

        if (!$errors) {
            db_query(
                'UPDATE users
                 SET username = ?, nama_lengkap = ?, email = ?, no_hp = ?, tanggal_lahir = ?, alamat_default = ?
                 WHERE id_user = ?',
                [
                    $form['username'],
                    $form['nama_lengkap'],
                    $form['email'],
                    $form['no_hp'],
                    $form['tanggal_lahir'] !== '' ? $form['tanggal_lahir'] : null,
                    $form['alamat_default'],
                    $userId,
                ]
            );
            $_SESSION['nama_lengkap'] = $form['nama_lengkap'];
            $_SESSION['username']     = $form['username'];
            header('Location: profile.php');
            exit;
        }
    } elseif ($action === 'save_avatar') {
        $tab    = 'profil';
        $mode   = 'edit';
        $choice = $_POST['avatar_choice'] ?? 'initials';

        if ($choice === 'initials') {
            db_query('UPDATE users SET foto_profil = NULL WHERE id_user = ?', [$userId]);
            header('Location: profile.php?mode=edit');
            exit;
        }

        if (!empty($_FILES['avatar_file']['name'])) {
            $file = $_FILES['avatar_file'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Gagal mengunggah foto.';
            } elseif ($file['size'] > 1024 * 1024) {
                $errors[] = 'Ukuran gambar maksimal 1 MB.';
            } else {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowedExt = ['jpg', 'jpeg', 'png'];
                $imgInfo = @getimagesize($file['tmp_name']);
                if (!in_array($ext, $allowedExt, true) || $imgInfo === false) {
                    $errors[] = 'Format gambar harus .JPG atau .PNG.';
                } else {
                    $uploadDir = __DIR__ . '/Images/avatars';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0775, true);
                    }
                    $filename = 'avatar_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                    $dest = $uploadDir . '/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $dest)) {
                        $relPath = 'Images/avatars/' . $filename;
                        db_query('UPDATE users SET foto_profil = ? WHERE id_user = ?', [$relPath, $userId]);
                        header('Location: profile.php?mode=edit');
                        exit;
                    } else {
                        $errors[] = 'Gagal menyimpan file foto ke server.';
                    }
                }
            }
        } elseif (!empty($profile['foto_profil'])) {
            header('Location: profile.php?mode=edit');
            exit;
        } else {
            $errors[] = 'Pilih file foto .JPG atau .PNG terlebih dahulu.';
        }
    } elseif ($action === 'change_password') {
        $tab  = 'password';
        $curr = (string) ($_POST['current_password'] ?? '');
        $newp = (string) ($_POST['new_password'] ?? '');
        $conf = (string) ($_POST['confirm_password'] ?? '');

        $authRow      = db_query('SELECT password_hash FROM users WHERE id_user = ? LIMIT 1', [$userId])->fetch();
        $checkCurrent = hash('sha256', AUTH_SALT . $curr);

        if ($curr === '' || $newp === '' || $conf === '') {
            $errors[] = 'Semua kolom password wajib diisi.';
        } elseif (!$authRow || !hash_equals((string) $authRow['password_hash'], $checkCurrent)) {
            $errors[] = 'Password saat ini tidak sesuai.';
        } elseif (strlen($newp) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        } elseif ($newp !== $conf) {
            $errors[] = 'Konfirmasi password baru tidak cocok.';
        } else {
            $newHash = hash('sha256', AUTH_SALT . $newp);
            db_query('UPDATE users SET password_hash = ? WHERE id_user = ?', [$newHash, $userId]);
            $success = 'Password Anda berhasil diperbarui.';
        }
    } elseif ($action === 'confirm_return' && $isCustomer) {
        $tab      = 'pengembalian';
        $rentalId = (int) ($_POST['id_rental'] ?? 0);

        $rental = db_query(
            'SELECT r.id_rental, r.tanggal_selesai_sewa, r.status_sewa, ret.id_return
             FROM rentals r
             LEFT JOIN returns ret ON ret.id_rental = r.id_rental
             WHERE r.id_rental = ? AND r.id_user = ?
             LIMIT 1',
            [$rentalId, $userId]
        )->fetch();

        if (!$rental) {
            $errors[] = 'Transaksi penyewaan tidak ditemukan.';
        } elseif ($rental['status_sewa'] === 'selesai' || $rental['status_sewa'] === 'dibatalkan') {
            $errors[] = 'Transaksi penyewaan ini sudah selesai.';
        } elseif (!empty($rental['id_return'])) {
            $errors[] = 'Pengajuan pengembalian untuk transaksi ini sudah tercatat.';
        } else {
            $items = db_query(
                'SELECT qty, harga_per_hari FROM rental_items WHERE id_rental = ?',
                [$rentalId]
            )->fetchAll();

            $dueTs   = strtotime(substr($rental['tanggal_selesai_sewa'], 0, 10) . ' 00:00:00');
            $todayTs = strtotime(date('Y-m-d') . ' 00:00:00');
            $lateDays = ($todayTs > $dueTs) ? (int) floor(($todayTs - $dueTs) / 86400) : 0;

            $totalDenda = 0.0;
            foreach ($items as $it) {
                $totalDenda += $lateDays * (float) $it['harga_per_hari'] * (int) $it['qty'];
            }

            db_query(
                'INSERT INTO returns (id_rental, tanggal_kembali_aktual, kondisi_barang, denda, catatan_pengembalian, status_retur)
                 VALUES (?, NOW(), ?, ?, ?, ?)',
                [
                    $rentalId,
                    'baik',
                    $totalDenda,
                    'Pengajuan pengembalian mandiri oleh customer (Datang ke Toko).',
                    'menunggu_pengecekan',
                ]
            );

            header('Location: profile.php?tab=pengembalian&return_ok=1');
            exit;
        }
    } elseif ($action === 'add_product' && $isAdmin) {
        $tab  = 'produk';
        $mode = 'add';

        $prodForm['nama_produk']      = trim($_POST['nama_produk'] ?? '');
        $prodForm['id_category']      = (string) ((int) ($_POST['id_category'] ?? 0));
        $prodForm['brand']            = trim($_POST['brand'] ?? '');
        $prodForm['kapasitas_ukuran'] = trim($_POST['kapasitas_ukuran'] ?? '');
        $prodForm['harga_per_hari']   = preg_replace('/[^0-9]/', '', $_POST['harga_per_hari'] ?? '');
        $prodForm['badge']            = $_POST['badge'] ?? 'None';
        $prodForm['nama_warna']       = trim($_POST['nama_warna'] ?? '');
        $prodForm['stok_awal']        = preg_replace('/[^0-9]/', '', $_POST['stok_awal'] ?? '0');
        $prodForm['deskripsi']        = trim($_POST['deskripsi'] ?? '');

        $allowedBadges = ['None', 'Best Seller', 'New', 'Limited Stock'];
        if (!in_array($prodForm['badge'], $allowedBadges, true)) {
            $prodForm['badge'] = 'None';
        }

        if ($prodForm['nama_produk'] === '') {
            $errors[] = 'Nama produk wajib diisi.';
        }
        if ((int) $prodForm['id_category'] <= 0) {
            $errors[] = 'Kategori produk wajib dipilih.';
        }
        if ($prodForm['brand'] === '') {
            $errors[] = 'Brand produk wajib diisi.';
        }
        if ($prodForm['harga_per_hari'] === '' || (float) $prodForm['harga_per_hari'] <= 0) {
            $errors[] = 'Harga sewa per hari harus lebih dari 0.';
        }
        if ($prodForm['nama_warna'] === '') {
            $prodForm['nama_warna'] = 'Standard';
        }

        $catRow = null;
        if ((int) $prodForm['id_category'] > 0) {
            $catRow = db_query(
                'SELECT id_category, icon_url FROM categories WHERE id_category = ? LIMIT 1',
                [(int) $prodForm['id_category']]
            )->fetch();
            if (!$catRow) {
                $errors[] = 'Kategori yang dipilih tidak ditemukan.';
            }
        }

        $uploadedImg = null;
        if (!$errors) {
            $uploadedImg = handle_product_image_upload($_FILES['product_image'] ?? [], $errors);
        }

        if (!$errors && $catRow) {
            global $pdo;
            $savedImagePath = $uploadedImg ?? (string) $catRow['icon_url'];
            $pdo->beginTransaction();
            try {
                db_query(
                    'INSERT INTO products (id_category, nama_produk, brand, kapasitas_ukuran, harga_per_hari, deskripsi, gambar_utama, badge, is_popular, rating_rata_rata, total_disewa)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 5.0, 0)',
                    [
                        (int) $prodForm['id_category'],
                        $prodForm['nama_produk'],
                        $prodForm['brand'],
                        $prodForm['kapasitas_ukuran'] !== '' ? $prodForm['kapasitas_ukuran'] : null,
                        (float) $prodForm['harga_per_hari'],
                        $prodForm['deskripsi'] !== '' ? $prodForm['deskripsi'] : null,
                        $savedImagePath,
                        $prodForm['badge'],
                    ]
                );
                $newProductId = (int) $pdo->lastInsertId();

                db_query(
                    'INSERT INTO product_variants (id_product, nama_warna, kode_hex, gambar_varian, stok_tersedia)
                     VALUES (?, ?, ?, ?, ?)',
                    [
                        $newProductId,
                        $prodForm['nama_warna'],
                        '#18181B',
                        $savedImagePath,
                        max(0, (int) $prodForm['stok_awal']),
                    ]
                );

                $pdo->commit();
                header('Location: profile.php?tab=produk&prod_added=1');
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Terjadi kesalahan saat menyimpan produk baru.';
            }
        }
    } elseif ($action === 'edit_product' && $isAdmin) {
        $tab       = 'produk';
        $mode      = 'edit';
        $productId = (int) ($_POST['id_product'] ?? 0);

        $existingProd = db_query(
            'SELECT * FROM products WHERE id_product = ? LIMIT 1',
            [$productId]
        )->fetch();

        if (!$existingProd) {
            $errors[] = 'Produk yang akan diubah tidak ditemukan.';
        } else {
            $prodForm['nama_produk']      = trim($_POST['nama_produk'] ?? '');
            $prodForm['id_category']      = (string) ((int) ($_POST['id_category'] ?? 0));
            $prodForm['brand']            = trim($_POST['brand'] ?? '');
            $prodForm['kapasitas_ukuran'] = trim($_POST['kapasitas_ukuran'] ?? '');
            $prodForm['harga_per_hari']   = preg_replace('/[^0-9]/', '', $_POST['harga_per_hari'] ?? '');
            $prodForm['badge']            = $_POST['badge'] ?? 'None';
            $prodForm['deskripsi']        = trim($_POST['deskripsi'] ?? '');

            $allowedBadges = ['None', 'Best Seller', 'New', 'Limited Stock'];
            if (!in_array($prodForm['badge'], $allowedBadges, true)) {
                $prodForm['badge'] = 'None';
            }

            if ($prodForm['nama_produk'] === '') {
                $errors[] = 'Nama produk wajib diisi.';
            }
            if ((int) $prodForm['id_category'] <= 0) {
                $errors[] = 'Kategori produk wajib dipilih.';
            }
            if ($prodForm['brand'] === '') {
                $errors[] = 'Brand produk wajib diisi.';
            }
            if ($prodForm['harga_per_hari'] === '' || (float) $prodForm['harga_per_hari'] <= 0) {
                $errors[] = 'Harga sewa per hari harus lebih dari 0.';
            }

            $uploadedImg = null;
            if (!$errors) {
                $uploadedImg = handle_product_image_upload($_FILES['product_image'] ?? [], $errors);
            }

            if (!$errors) {
                global $pdo;
                $finalImagePath = $uploadedImg ?? (string) $existingProd['gambar_utama'];
                $varNames       = $_POST['variant_warna'] ?? [];
                $varStocks      = $_POST['variant_stok'] ?? [];
                $newVarWarna    = trim($_POST['new_variant_warna'] ?? '');
                $newVarStok     = max(0, (int) preg_replace('/[^0-9]/', '', $_POST['new_variant_stok'] ?? '0'));

                $pdo->beginTransaction();
                try {
                    db_query(
                        'UPDATE products
                         SET id_category = ?, nama_produk = ?, brand = ?, kapasitas_ukuran = ?,
                             harga_per_hari = ?, deskripsi = ?, gambar_utama = ?, badge = ?
                         WHERE id_product = ?',
                        [
                            (int) $prodForm['id_category'],
                            $prodForm['nama_produk'],
                            $prodForm['brand'],
                            $prodForm['kapasitas_ukuran'] !== '' ? $prodForm['kapasitas_ukuran'] : null,
                            (float) $prodForm['harga_per_hari'],
                            $prodForm['deskripsi'] !== '' ? $prodForm['deskripsi'] : null,
                            $finalImagePath,
                            $prodForm['badge'],
                            $productId,
                        ]
                    );

                    if (is_array($varNames)) {
                        foreach ($varNames as $vid => $vWarnaRaw) {
                            $vidInt   = (int) $vid;
                            $vWarna   = trim((string) $vWarnaRaw);
                            $vStokRaw = isset($varStocks[$vid]) ? (string) $varStocks[$vid] : '0';
                            $vStok    = max(0, (int) preg_replace('/[^0-9]/', '', $vStokRaw));

                            if ($vidInt > 0 && $vWarna !== '') {
                                if ($uploadedImg !== null) {
                                    db_query(
                                        'UPDATE product_variants
                                         SET nama_warna = ?, stok_tersedia = ?, gambar_varian = ?
                                         WHERE id_variant = ? AND id_product = ?',
                                        [$vWarna, $vStok, $finalImagePath, $vidInt, $productId]
                                    );
                                } else {
                                    db_query(
                                        'UPDATE product_variants
                                         SET nama_warna = ?, stok_tersedia = ?
                                         WHERE id_variant = ? AND id_product = ?',
                                        [$vWarna, $vStok, $vidInt, $productId]
                                    );
                                }
                            }
                        }
                    }

                    if ($newVarWarna !== '') {
                        db_query(
                            'INSERT INTO product_variants (id_product, nama_warna, kode_hex, gambar_varian, stok_tersedia)
                             VALUES (?, ?, ?, ?, ?)',
                            [$productId, $newVarWarna, '#18181B', $finalImagePath, $newVarStok]
                        );
                    }

                    $pdo->commit();
                    header('Location: profile.php?tab=produk&prod_updated=1');
                    exit;
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $errors[] = 'Gagal menyimpan perubahan produk.';
                }
            }
        }
    } elseif ($action === 'delete_product' && $isAdmin) {
        $tab       = 'produk';
        $mode      = 'edit';
        $productId = (int) ($_POST['id_product'] ?? 0);

        $inRental = db_query(
            'SELECT id_rental_item FROM rental_items WHERE id_product = ? LIMIT 1',
            [$productId]
        )->fetch();

        if ($inRental) {
            $errors[] = 'Produk tidak dapat dihapus karena sudah tercatat pada riwayat transaksi penyewaan.';
        } else {
            try {
                db_query('DELETE FROM products WHERE id_product = ?', [$productId]);
                header('Location: profile.php?tab=produk&prod_deleted=1');
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Gagal menghapus produk dari database.';
            }
        }
    }
}

$profile  = current_user_profile();
$initials = make_initials($profile['nama_lengkap'] ?? $profile['username'] ?? 'CR');
$hasPhoto = !empty($profile['foto_profil']);
$photoUrl = $hasPhoto ? img_path($profile['foto_profil']) : '';

if ($hasPhoto) {
    $miniAvatarHtml = '<img src="' . e($photoUrl) . '" alt="Foto Profil" />';
    $bigAvatarHtml  = '<img src="' . e($photoUrl) . '" alt="Foto Profil" />';
    $modalPhotoHtml = '<img src="' . e($photoUrl) . '" alt="Foto Profil" />';
} else {
    $miniAvatarHtml = '<span class="profile-avatar-initials">' . e($initials) . '</span>';
    $bigAvatarHtml  = '<span class="profile-avatar-initials profile-avatar-initials--lg">' . e($initials) . '</span>';
    $modalPhotoHtml = '<span class="profile-avatar-icon profile-avatar-icon--lg"></span>';
}

$alertHtml = '';
if ($errors) {
    $alertHtml = '<div class="profile-alert profile-alert--error">' . e(implode(' ', $errors)) . '</div>';
} elseif ($success !== '' && !($tab === 'produk' && $mode === 'view')) {
    $alertHtml = '<div class="profile-alert profile-alert--success">' . e($success) . '</div>';
}

// =========================================================
// DATA ADMIN: TAB PRODUK (LIST / ADD / EDIT)
// =========================================================
$statTotalProduk     = '0';
$statStokTersedia    = '0';
$statStokMenipis     = '0';
$statStokHabis       = '0';
$stockTabSemuaCls    = 'stock-filter-tab';
$stockTabMenipisCls  = 'stock-filter-tab';
$stockTabHabisCls    = 'stock-filter-tab';
$adminCatOptions     = '<option value="">Semua Kategori</option>';
$adminSearchQ        = '';
$adminProductRows    = '';
$adminFormCatOpts    = '<option value="">Pilih kategori</option>';
$adminFormBadgeOpts  = '';
$productSuccessHtml  = '';
$editProdId          = '';
$editProdImage       = '';
$editVariantsHtml    = '';

if ($isAdmin) {
    $allCategories = db_query('SELECT id_category, nama_kategori, slug_kategori FROM categories ORDER BY id_category ASC')->fetchAll();

    if ($tab === 'produk' && $mode === 'view') {
        if ($success !== '') {
            $productSuccessHtml = '<div class="prod-success-banner">'
                . '<span class="prod-success-banner__check">&#10003;</span>'
                . '<span>' . e($success) . '</span>'
                . '</div>';
        }

        $statsRows = db_query(
            'SELECT p.id_product, COALESCE(SUM(pv.stok_tersedia), 0) AS total_stok
             FROM products p
             LEFT JOIN product_variants pv ON pv.id_product = p.id_product
             GROUP BY p.id_product'
        )->fetchAll();

        $cntTotal   = count($statsRows);
        $cntAvail   = 0;
        $cntLow     = 0;
        $cntEmpty   = 0;
        foreach ($statsRows as $sr) {
            $st = (int) $sr['total_stok'];
            if ($st <= 0) {
                $cntEmpty++;
            } elseif ($st <= 5) {
                $cntLow++;
                $cntAvail++;
            } else {
                $cntAvail++;
            }
        }
        $statTotalProduk  = (string) $cntTotal;
        $statStokTersedia = (string) $cntAvail;
        $statStokMenipis  = (string) $cntLow;
        $statStokHabis    = (string) $cntEmpty;

        $stockFilter = $_GET['stock'] ?? 'semua';
        if (!in_array($stockFilter, ['semua', 'menipis', 'habis'], true)) {
            $stockFilter = 'semua';
        }
        $stockTabSemuaCls   = 'stock-filter-tab' . ($stockFilter === 'semua' ? ' is-active' : '');
        $stockTabMenipisCls = 'stock-filter-tab' . ($stockFilter === 'menipis' ? ' is-active' : '');
        $stockTabHabisCls   = 'stock-filter-tab' . ($stockFilter === 'habis' ? ' is-active' : '');

        $catSlugFilter = trim($_GET['cat'] ?? '');
        $adminSearchQ  = trim($_GET['q'] ?? '');

        $buildStockTabUrl = static function (string $targetStock) use ($catSlugFilter, $adminSearchQ): string {
            $params = ['tab' => 'produk'];
            if ($targetStock !== 'semua') {
                $params['stock'] = $targetStock;
            }
            if ($catSlugFilter !== '') {
                $params['cat'] = $catSlugFilter;
            }
            if ($adminSearchQ !== '') {
                $params['q'] = $adminSearchQ;
            }
            return 'profile.php?' . http_build_query($params);
        };

        $stockTabSemuaUrl   = $buildStockTabUrl('semua');
        $stockTabMenipisUrl = $buildStockTabUrl('menipis');
        $stockTabHabisUrl   = $buildStockTabUrl('habis');

        foreach ($allCategories as $cat) {
            $sel = ($catSlugFilter === $cat['slug_kategori']) ? ' selected="selected"' : '';
            $adminCatOptions .= '<option value="' . e($cat['slug_kategori']) . '"' . $sel . '>' . e($cat['nama_kategori']) . '</option>';
        }

        $whereClauses = [];
        $whereValues  = [];
        if ($catSlugFilter !== '') {
            $whereClauses[] = 'c.slug_kategori = ?';
            $whereValues[]  = $catSlugFilter;
        }
        if ($adminSearchQ !== '') {
            $whereClauses[] = '(p.nama_produk LIKE ? OR p.brand LIKE ?)';
            $like = '%' . $adminSearchQ . '%';
            $whereValues[] = $like;
            $whereValues[] = $like;
        }

        $whereSql  = $whereClauses ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';
        $havingSql = '';
        if ($stockFilter === 'menipis') {
            $havingSql = 'HAVING COALESCE(SUM(pv.stok_tersedia), 0) BETWEEN 1 AND 5';
        } elseif ($stockFilter === 'habis') {
            $havingSql = 'HAVING COALESCE(SUM(pv.stok_tersedia), 0) <= 0';
        }

        $productsList = db_query(
            'SELECT p.id_product, p.nama_produk, p.brand, p.kapasitas_ukuran, p.harga_per_hari, p.gambar_utama,
                    c.nama_kategori, c.slug_kategori,
                    COALESCE(SUM(pv.stok_tersedia), 0) AS stok_total
             FROM products p
             JOIN categories c ON c.id_category = p.id_category
             LEFT JOIN product_variants pv ON pv.id_product = p.id_product
             ' . $whereSql . '
             GROUP BY p.id_product, p.nama_produk, p.brand, p.kapasitas_ukuran, p.harga_per_hari, p.gambar_utama, c.nama_kategori, c.slug_kategori
             ' . $havingSql . '
             ORDER BY p.created_at DESC, p.id_product DESC',
            $whereValues
        )->fetchAll();

        $variantsByProd = [];
        if ($productsList) {
            $prodIds = array_map(static fn($r) => (int) $r['id_product'], $productsList);
            $ph = implode(',', array_fill(0, count($prodIds), '?'));
            $vRows = db_query(
                "SELECT id_variant, id_product, nama_warna, stok_tersedia
                 FROM product_variants
                 WHERE id_product IN ($ph)
                 ORDER BY id_variant ASC",
                $prodIds
            )->fetchAll();
            foreach ($vRows as $vr) {
                $variantsByProd[(int) $vr['id_product']][] = $vr;
            }
        }

        if (!$productsList) {
            $adminProductRows = '<div class="rental-empty">'
                . '<p class="rental-empty__title">Tidak ada produk yang cocok dengan filter.</p>'
                . '<p class="rental-empty__sub">Ubah kata kunci pencarian atau tambahkan produk baru ke katalog.</p>'
                . '</div>';
        } else {
            foreach ($productsList as $prod) {
                $pid       = (int) $prod['id_product'];
                $pVars     = $variantsByProd[$pid] ?? [];
                $stokTotal = (int) $prod['stok_total'];
                $subMeta   = trim($prod['brand'] . ($prod['kapasitas_ukuran'] ? ' · ' . $prod['kapasitas_ukuran'] : ''));
                $imgSrc    = img_path($prod['gambar_utama']);

                if ($stokTotal <= 0) {
                    $statusHtml = '<span class="stock-pill stock-pill--red">Habis (0 unit)</span>';
                } elseif ($stokTotal <= 5) {
                    $statusHtml = '<span class="stock-pill stock-pill--orange">Menipis (' . $stokTotal . ' unit)</span>';
                } else {
                    $statusHtml = '<span class="stock-pill stock-pill--green">Tersedia (' . $stokTotal . ' unit)</span>';
                }

                if (count($pVars) > 1) {
                    $varLines = [];
                    foreach ($pVars as $pv) {
                        $varLines[] = e($pv['nama_warna']) . ' (' . (int) $pv['stok_tersedia'] . ')';
                    }
                    $variantHtml = '<span class="stock-variant-text">' . implode(', ', $varLines) . '</span>';
                } elseif (count($pVars) === 1) {
                    $variantHtml = '<span class="stock-variant-text">' . e($pVars[0]['nama_warna']) . '</span>';
                } else {
                    $variantHtml = '<span class="stock-variant-text">-</span>';
                }

                $editUrl = 'profile.php?tab=produk&amp;mode=edit&amp;id_product=' . $pid;

                $adminProductRows .= '<div class="stock-table__row" data-cat="' . e($prod['slug_kategori']) . '" data-name="' . e(strtolower($prod['nama_produk'] . ' ' . $prod['brand'] . ' ' . ($prod['kapasitas_ukuran'] ?? '') . ' ' . $prod['nama_kategori'])) . '">'
                    . '<div class="stock-prod-cell">'
                    . '<div class="stock-prod-thumb"><img src="' . e($imgSrc) . '" alt="' . e($prod['nama_produk']) . '" /></div>'
                    . '<div>'
                    . '<p class="stock-prod-name">' . e($prod['nama_produk']) . '</p>'
                    . '<p class="stock-prod-sub">' . e($subMeta) . '</p>'
                    . '</div>'
                    . '</div>'
                    . '<div class="stock-cell-text">' . e($prod['nama_kategori']) . '</div>'
                    . '<div>' . $variantHtml . '</div>'
                    . '<div class="stock-cell-price">' . e(rupiah($prod['harga_per_hari'])) . '</div>'
                    . '<div>' . $statusHtml . '</div>'
                    . '<div class="stock-actions-cell">'
                    . '<a href="' . $editUrl . '" class="stock-edit-btn">Edit</a>'
                    . '</div>'
                    . '</div>';
            }
        }
    }

    if ($tab === 'produk' && $mode === 'edit') {
        $reqProdId = (int) ($_GET['id_product'] ?? $_POST['id_product'] ?? 0);
        $editProd  = db_query('SELECT * FROM products WHERE id_product = ? LIMIT 1', [$reqProdId])->fetch();

        if (!$editProd) {
            header('Location: profile.php?tab=produk');
            exit;
        }

        $editProdId    = (string) $editProd['id_product'];
        $editProdImage = img_path($editProd['gambar_utama']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $prodForm['nama_produk']      = $editProd['nama_produk'] ?? '';
            $prodForm['id_category']      = (string) ($editProd['id_category'] ?? '');
            $prodForm['brand']            = $editProd['brand'] ?? '';
            $prodForm['kapasitas_ukuran'] = $editProd['kapasitas_ukuran'] ?? '';
            $prodForm['harga_per_hari']   = (string) ((int) round((float) ($editProd['harga_per_hari'] ?? 0)));
            $prodForm['badge']            = $editProd['badge'] ?? 'None';
            $prodForm['deskripsi']        = $editProd['deskripsi'] ?? '';
        }

        $editVars = db_query(
            'SELECT id_variant, nama_warna, stok_tersedia FROM product_variants WHERE id_product = ? ORDER BY id_variant ASC',
            [$reqProdId]
        )->fetchAll();

        if (!$editVars) {
            $editVariantsHtml = '<p class="stock-variant-text">Belum ada varian warna. Tambahkan di bawah ini:</p>';
        } else {
            foreach ($editVars as $ev) {
                $vid    = (int) $ev['id_variant'];
                $vWarna = $_POST['variant_warna'][$vid] ?? $ev['nama_warna'];
                $vStok  = $_POST['variant_stok'][$vid] ?? (string) ((int) $ev['stok_tersedia']);
                $editVariantsHtml .= '<div class="edit-variant-row">'
                    . '<input type="text" name="variant_warna[' . $vid . ']" value="' . e((string) $vWarna) . '" title="Nama Varian Warna" />'
                    . '<div class="add-prod-unit-wrap">'
                    . '<input type="text" name="variant_stok[' . $vid . ']" value="' . e((string) $vStok) . '" title="Jumlah Stok Varian" />'
                    . '<span class="add-prod-unit-suffix">unit</span>'
                    . '</div>'
                    . '</div>';
            }
        }
    }

    if ($tab === 'produk' && ($mode === 'add' || $mode === 'edit')) {
        foreach ($allCategories as $cat) {
            $sel = ((string) $cat['id_category'] === $prodForm['id_category']) ? ' selected="selected"' : '';
            $adminFormCatOpts .= '<option value="' . (int) $cat['id_category'] . '"' . $sel . '>' . e($cat['nama_kategori']) . '</option>';
        }

        $badgeChoices = [
            'None'          => 'Tanpa Badge',
            'New'           => 'New',
            'Best Seller'   => 'Best Seller',
            'Limited Stock' => 'Limited Stock',
        ];
        foreach ($badgeChoices as $bVal => $bLabel) {
            $sel = ($prodForm['badge'] === $bVal) ? ' selected="selected"' : '';
            $adminFormBadgeOpts .= '<option value="' . e($bVal) . '"' . $sel . '>' . e($bLabel) . '</option>';
        }
    }
}

// =========================================================
// DATA CUSTOMER: RIWAYAT SEWA & PENGEMBALIAN ALAT
// =========================================================
$riwayatListHtml      = '';
$filterSemuaCls       = 'rental-filter__item';
$filterDisewaCls      = 'rental-filter__item';
$filterMenungguCls    = 'rental-filter__item';
$filterSelesaiCls     = 'rental-filter__item';
$returnKodeHtml       = '';
$returnCalcDate       = format_tanggal_indo(date('Y-m-d'));
$returnItemsHtml      = '';
$returnTotalDendaFmt  = 'Rp 0';
$selectedRentalId     = 0;
$hasActiveReturn      = false;

if ($isCustomer) {
    $statusFilter = $_GET['status'] ?? 'semua';
    if (!in_array($statusFilter, ['semua', 'sedang_disewa', 'menunggu_pengembalian', 'selesai'], true)) {
        $statusFilter = 'semua';
    }

    $filterSemuaCls    .= ($statusFilter === 'semua') ? ' is-active' : '';
    $filterDisewaCls   .= ($statusFilter === 'sedang_disewa') ? ' is-active' : '';
    $filterMenungguCls .= ($statusFilter === 'menunggu_pengembalian') ? ' is-active' : '';
    $filterSelesaiCls  .= ($statusFilter === 'selesai') ? ' is-active' : '';

    $rentals = db_query(
        'SELECT r.id_rental, r.kode_transaksi, r.tanggal_mulai_sewa, r.tanggal_selesai_sewa,
                r.total_bayar, r.status_sewa, ret.id_return, ret.status_retur
         FROM rentals r
         LEFT JOIN returns ret ON ret.id_rental = r.id_rental
         WHERE r.id_user = ?
         ORDER BY r.created_at DESC, r.id_rental DESC',
        [$userId]
    )->fetchAll();

    $rentalItemsById = [];
    if ($rentals) {
        $ids = array_map(static fn($r) => (int) $r['id_rental'], $rentals);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $itemRows = db_query(
            "SELECT ri.id_rental, ri.qty, ri.harga_per_hari, p.nama_produk, p.gambar_utama
             FROM rental_items ri
             JOIN products p ON p.id_product = ri.id_product
             WHERE ri.id_rental IN ($placeholders)
             ORDER BY ri.id_rental_item ASC",
            $ids
        )->fetchAll();

        foreach ($itemRows as $row) {
            $rentalItemsById[(int) $row['id_rental']][] = $row;
        }
    }

    $filteredRentals = [];
    foreach ($rentals as $r) {
        if ($r['status_sewa'] === 'dibatalkan') {
            continue;
        }
        $isDone = ($r['status_sewa'] === 'selesai' || ($r['status_retur'] ?? '') === 'selesai');
        $isWaitingReturn = (!$isDone && !empty($r['id_return']));
        $uiStatus = $isDone ? 'selesai' : ($isWaitingReturn ? 'menunggu_pengembalian' : 'sedang_disewa');
        $r['_ui_status'] = $uiStatus;

        if ($statusFilter === 'semua' || $statusFilter === $uiStatus) {
            $filteredRentals[] = $r;
        }
    }

    if (!$filteredRentals) {
        $riwayatListHtml = '<div class="rental-empty">'
            . '<p class="rental-empty__title">Belum ada data penyewaan pada kategori ini.</p>'
            . '<p class="rental-empty__sub">Mulai sewa perlengkapan outdoor pilihanmu dari katalog CampRent.</p>'
            . '<a href="product.php" class="profile-btn profile-btn--primary">Jelajahi Produk</a>'
            . '</div>';
    } else {
        foreach ($filteredRentals as $r) {
            $rid = (int) $r['id_rental'];
            $items = $rentalItemsById[$rid] ?? [];

            if ($r['_ui_status'] === 'selesai') {
                $badgeCls  = 'rental-badge rental-badge--done';
                $badgeText = 'Selesai';
            } elseif ($r['_ui_status'] === 'menunggu_pengembalian') {
                $badgeCls  = 'rental-badge rental-badge--pending';
                $badgeText = 'Menunggu Pengembalian';
            } else {
                $badgeCls  = 'rental-badge rental-badge--active';
                $badgeText = 'Sedang Disewa';
            }

            $itemsHtml = '';
            foreach ($items as $it) {
                $itemsHtml .= '<div class="rental-item">'
                    . '<div class="rental-item__thumb"><img src="' . e(img_path($it['gambar_utama'])) . '" alt="' . e($it['nama_produk']) . '" /></div>'
                    . '<div class="rental-item__meta">'
                    . '<p class="rental-item__name">' . e($it['nama_produk']) . '</p>'
                    . '<p class="rental-item__qty">' . (int) $it['qty'] . ' unit</p>'
                    . '</div>'
                    . '</div>';
            }

            $actionBtnHtml = '';
            if ($r['_ui_status'] === 'sedang_disewa') {
                $actionBtnHtml = '<a href="profile.php?tab=pengembalian&amp;id_rental=' . $rid . '" class="profile-btn profile-btn--primary">Kembalikan Alat</a>';
            } elseif ($r['_ui_status'] === 'menunggu_pengembalian') {
                $actionBtnHtml = '<a href="profile.php?tab=pengembalian&amp;id_rental=' . $rid . '" class="profile-btn profile-btn--outline">Detail Pengembalian</a>';
            }

            $riwayatListHtml .= '<div id="rental-' . (int) $r['id_rental'] . '" class="rental-card">'
                . '<div class="rental-card__top">'
                . '<div>'
                . '<p class="rental-card__code">' . e($r['kode_transaksi']) . '</p>'
                . '<p class="rental-card__dates">' . e(format_tanggal_indo($r['tanggal_mulai_sewa'])) . ' &#8211; ' . e(format_tanggal_indo($r['tanggal_selesai_sewa'])) . '</p>'
                . '</div>'
                . '<span class="' . $badgeCls . '">' . e($badgeText) . '</span>'
                . '</div>'
                . '<div class="rental-card__items">' . $itemsHtml . '</div>'
                . '<div class="rental-card__bottom">'
                . '<div class="rental-card__total">'
                . '<span class="rental-card__total-label">Total Sewa</span>'
                . '<span class="rental-card__total-val">' . e(rupiah($r['total_bayar'])) . '</span>'
                . '</div>'
                . $actionBtnHtml
                . '</div>'
                . '</div>';
        }
    }

    $activeRentals = array_values(array_filter(
        $rentals,
        static fn($r) => $r['status_sewa'] !== 'selesai' && $r['status_sewa'] !== 'dibatalkan'
    ));

    if ($activeRentals) {
        $hasActiveReturn  = true;
        $requestedId      = (int) ($_GET['id_rental'] ?? 0);
        $selectedRental   = $activeRentals[0];

        foreach ($activeRentals as $ar) {
            if ((int) $ar['id_rental'] === $requestedId) {
                $selectedRental = $ar;
                break;
            }
        }

        $selectedRentalId = (int) $selectedRental['id_rental'];

        if (count($activeRentals) > 1) {
            $opts = '';
            foreach ($activeRentals as $ar) {
                $sel = ((int) $ar['id_rental'] === $selectedRentalId) ? ' selected="selected"' : '';
                $opts .= '<option value="' . (int) $ar['id_rental'] . '"' . $sel . '>' . e($ar['kode_transaksi']) . '</option>';
            }
            $returnKodeHtml = '<select id="return-rental-select" class="return-code-select" title="Pilih Kode Transaksi">' . $opts . '</select>';
        } else {
            $returnKodeHtml = '<span class="return-summary__code">' . e($selectedRental['kode_transaksi']) . '</span>';
        }

        $mulaiFmt   = format_tanggal_indo($selectedRental['tanggal_mulai_sewa']);
        $selesaiFmt = format_tanggal_indo($selectedRental['tanggal_selesai_sewa']);

        $dueTs    = strtotime(substr($selectedRental['tanggal_selesai_sewa'], 0, 10) . ' 00:00:00');
        $todayTs  = strtotime(date('Y-m-d') . ' 00:00:00');
        $lateDays = ($todayTs > $dueTs) ? (int) floor(($todayTs - $dueTs) / 86400) : 0;

        $totalDenda = 0.0;
        $selItems   = $rentalItemsById[$selectedRentalId] ?? [];

        foreach ($selItems as $it) {
            $qty       = (int) $it['qty'];
            $rate      = (float) $it['harga_per_hari'];
            $itemDenda = $lateDays * $rate * $qty;
            $totalDenda += $itemDenda;

            $dendaClass = $lateDays > 0 ? 'return-fine__amount is-late' : 'return-fine__amount';
            $dendaLabel = $lateDays > 0 ? ($lateDays . ' hari terlambat') : 'Tepat waktu';

            $returnItemsHtml .= '<div class="return-table__row">'
                . '<div class="return-item-cell">'
                . '<div class="rental-item__thumb"><img src="' . e(img_path($it['gambar_utama'])) . '" alt="' . e($it['nama_produk']) . '" /></div>'
                . '<span class="rental-item__name">' . e($it['nama_produk']) . '</span>'
                . '</div>'
                . '<span class="return-cell">' . e($mulaiFmt) . '</span>'
                . '<span class="return-cell">' . e($selesaiFmt) . '</span>'
                . '<span class="return-cell">' . $qty . '</span>'
                . '<div class="return-fine">'
                . '<span class="' . $dendaClass . '">' . e(rupiah($itemDenda)) . '</span>'
                . '<span class="return-fine__days">' . e($dendaLabel) . '</span>'
                . '</div>'
                . '</div>';
        }

        $returnTotalDendaFmt = rupiah($totalDenda);
    }
}

$navProfilClass       = 'profile-subnav__item' . ($tab === 'profil' ? ' is-active' : '');
$navPassClass         = 'profile-subnav__item' . ($tab === 'password' ? ' is-active' : '');
$navProdukClass       = 'profile-subnav__item' . ($tab === 'produk' ? ' is-active' : '');
$navKonfirmasiClass   = 'profile-subnav__item' . ($tab === 'konfirmasi' ? ' is-active' : '');
$navRiwayatClass      = 'profile-subnav__item' . ($tab === 'riwayat' ? ' is-active' : '');
$navPengembalianClass = 'profile-subnav__item' . ($tab === 'pengembalian' ? ' is-active' : '');

$isViewMode           = ($tab === 'profil' && $mode === 'view');
$isEditMode           = ($tab === 'profil' && $mode === 'edit');
$isPasswordTab        = ($tab === 'password');
$isProdukListTab      = ($tab === 'produk' && $mode === 'view' && $isAdmin);
$isProdukAddTab       = ($tab === 'produk' && $mode === 'add' && $isAdmin);
$isProdukEditTab      = ($tab === 'produk' && $mode === 'edit' && $isAdmin);
$isKonfirmasiTab      = ($tab === 'konfirmasi' && $isAdmin);
$isRiwayatTab         = ($tab === 'riwayat' && $isCustomer);
$isPengembalianTab    = ($tab === 'pengembalian' && $isCustomer);
$isPengembalianEmpty  = ($isPengembalianTab && !$hasActiveReturn);
$isPengembalianForm   = ($isPengembalianTab && $hasActiveReturn);

$pageTitle = 'Profil Saya – CampRent';
if ($tab === 'password') {
    $pageTitle = 'Ubah Password – CampRent';
} elseif ($tab === 'produk') {
    $pageTitle = 'Kelola Produk – CampRent';
} elseif ($tab === 'konfirmasi') {
    $pageTitle = 'Konfirmasi Pengembalian – CampRent';
} elseif ($tab === 'riwayat') {
    $pageTitle = 'Riwayat Sewa – CampRent';
} elseif ($tab === 'pengembalian') {
    $pageTitle = 'Pengembalian Alat – CampRent';
}

show_page('profile', [
    'is_admin'                => $isAdmin,
    'is_customer'             => $isCustomer,
    'is_view_mode'            => $isViewMode,
    'is_edit_mode'            => $isEditMode,
    'is_password_tab'         => $isPasswordTab,
    'is_produk_list_tab'      => $isProdukListTab,
    'is_produk_add_tab'       => $isProdukAddTab,
    'is_produk_edit_tab'      => $isProdukEditTab,
    'is_konfirmasi_tab'       => $isKonfirmasiTab,
    'is_riwayat_tab'          => $isRiwayatTab,
    'is_pengembalian_tab'     => $isPengembalianTab,
    'is_pengembalian_empty'   => $isPengembalianEmpty,
    'is_pengembalian_form'    => $isPengembalianForm,
    'nav_profil_class'        => $navProfilClass,
    'nav_pass_class'          => $navPassClass,
    'nav_produk_class'        => $navProdukClass,
    'nav_konfirmasi_class'    => $navKonfirmasiClass,
    'nav_riwayat_class'       => $navRiwayatClass,
    'nav_pengembalian_class'  => $navPengembalianClass,
    'alert_html'              => $alertHtml,
    'mini_avatar_html'        => $miniAvatarHtml,
    'big_avatar_html'         => $bigAvatarHtml,
    'modal_photo_html'        => $modalPhotoHtml,
    'user_initials'           => $initials,
    'avatar_choice_val'       => $hasPhoto ? 'photo' : 'initials',
    'initials_selected_cls'   => 'avatar-choice' . (!$hasPhoto ? ' is-selected' : ''),
    'photo_selected_cls'      => 'avatar-choice' . ($hasPhoto ? ' is-selected' : ''),
    'username'                => $isEditMode ? $form['username'] : ($profile['username'] ?? ''),
    'nama_lengkap'            => $isEditMode ? $form['nama_lengkap'] : ($profile['nama_lengkap'] ?? ''),
    'email'                   => $isEditMode ? $form['email'] : ($profile['email'] ?? ''),
    'no_hp'                   => $isEditMode ? $form['no_hp'] : ($profile['no_hp'] ?? ''),
    'tanggal_lahir_display'   => format_tanggal_indo($profile['tanggal_lahir'] ?? null),
    'tanggal_lahir_raw'       => $form['tanggal_lahir'],
    'alamat_display'          => trim((string) ($profile['alamat_default'] ?? '')) !== '' ? $profile['alamat_default'] : '-',
    'alamat_raw'              => $form['alamat_default'],
    'stat_total_produk'       => $statTotalProduk,
    'stat_stok_tersedia'      => $statStokTersedia,
    'stat_stok_menipis'       => $statStokMenipis,
    'stat_stok_habis'         => $statStokHabis,
    'stock_tab_semua_cls'     => $stockTabSemuaCls,
    'stock_tab_menipis_cls'   => $stockTabMenipisCls,
    'stock_tab_habis_cls'     => $stockTabHabisCls,
    'stock_tab_semua_cls'     => $stockTabSemuaCls,
    'stock_tab_menipis_cls'   => $stockTabMenipisCls,
    'stock_tab_habis_cls'     => $stockTabHabisCls,
    'stock_tab_semua_url'     => $stockTabSemuaUrl ?? 'profile.php?tab=produk',
    'stock_tab_menipis_url'   => $stockTabMenipisUrl ?? 'profile.php?tab=produk&stock=menipis',
    'stock_tab_habis_url'     => $stockTabHabisUrl ?? 'profile.php?tab=produk&stock=habis',
    'admin_cat_options'       => $adminCatOptions,
    'admin_search_q'          => $adminSearchQ,
    'admin_product_rows'      => $adminProductRows,
    'product_success_html'    => $productSuccessHtml,
    'admin_form_cat_opts'     => $adminFormCatOpts,
    'admin_form_badge_opts'   => $adminFormBadgeOpts,
    'prod_nama'               => $prodForm['nama_produk'],
    'prod_brand'              => $prodForm['brand'],
    'prod_kapasitas'          => $prodForm['kapasitas_ukuran'],
    'prod_harga'              => $prodForm['harga_per_hari'],
    'prod_warna'              => $prodForm['nama_warna'],
    'prod_stok_awal'          => $prodForm['stok_awal'],
    'prod_deskripsi'          => $prodForm['deskripsi'],
    'edit_prod_id'            => $editProdId,
    'edit_prod_image'         => $editProdImage,
    'edit_variants_html'      => $editVariantsHtml,
    'filter_semua_cls'        => $filterSemuaCls,
    'filter_disewa_cls'       => $filterDisewaCls,
    'filter_menunggu_cls'     => $filterMenungguCls,
    'filter_selesai_cls'      => $filterSelesaiCls,
    'riwayat_list_html'       => $riwayatListHtml,
    'selected_rental_id'      => (string) $selectedRentalId,
    'return_kode_html'        => $returnKodeHtml,
    'return_calc_date'        => $returnCalcDate,
    'return_items_html'       => $returnItemsHtml,
    'return_total_denda_fmt'  => $returnTotalDendaFmt,
], $pageTitle, '', '');
