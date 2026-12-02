<?php

require_once __DIR__ . '/includes/view.php';

/*
|--------------------------------------------------------------------------
| FAQ PAGE
|--------------------------------------------------------------------------
| Halaman FAQ CampRent.
| Tidak membutuhkan query database khusus untuk daftar pertanyaan.
| Navbar, notifikasi, cart, profile, dan footer menggunakan layout utama.
|--------------------------------------------------------------------------
*/

show_page(
    'faq',
    [],
    'FAQ – CampRent',
    '/faq',
    ''
);