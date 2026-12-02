<?php
// about_us.php - the About Us page (Figma node "About Us").
// The page only shows text, so nothing is read from or saved in the database.
// The values below are handed to templates/pages/about_us.xhtml.
require_once __DIR__ . '/includes/view.php';

// The four number cards next to "Tentang CampRent".
// 'label_2' is the second line of the label (empty = the label has one line).
$stats = [
    ['value' => '500+',         'label' => 'Unit Perlengkapan Terawat',    'label_2' => ''],
    ['value' => '1 Basecamp',   'label' => 'Seturan & Prawirotaman,',      'label_2' => 'Yogyakarta'],
    ['value' => '08:00 – 21:00', 'label' => 'Buka Setiap Hari',            'label_2' => ''],
    ['value' => '100% QC',      'label' => 'Pengecekan Sebelum',           'label_2' => 'Sewa'],
];

// The team cards. 'gear_1' and 'gear_2' are the two lines of the small grey text.
$team = [
    [
        'name'   => 'Angellyna Rocinta Lumban Toruan',
        'role'   => 'Product Catalog & Experience',
        'gear_1' => 'ID 250713327 · Gear Favorit: Consina',
        'gear_2' => 'Magnum 4',
        'avatar' => 'Images/PP-wewok.svg',
    ],
    [
        'name'   => 'Dionisius Oktavianus Aldo',
        'role'   => 'Operations & Store Network',
        'gear_1' => 'ID 250713324 · Gear Favorit: Salomon X Ultra',
        'gear_2' => '5',
        'avatar' => 'Images/PP-Dio.svg',
    ],
    [
        'name'   => 'Miracle Careen Wongkar',
        'role'   => 'Customer Support & Quality Control',
        'gear_1' => "ID 250713325 · Gear Favorit: Arc'teryx Beta",
        'gear_2' => 'Jacket',
        'avatar' => 'Images/PP-wewok.svg',
    ],
    [
        'name'   => 'Parardhya Grhasenctia Buty Jayawardhana',
        'role'   => 'UI Architecture & Design System',
        'gear_1' => 'ID 250713348 · Gear Favorit: Carrier Eiger 35',
        'gear_2' => 'Liter',
        'avatar' => 'Images/PP-Ard.svg',
    ],
    [
        'name'   => 'Yohanes Krisostomus Wora',
        'role'   => 'Frontend Engineering & Interactive Flows',
        'gear_1' => 'ID 250713311 · Gear Favorit: Elfs Active',
        'gear_2' => 'Trekking Pole',
        'avatar' => 'Images/PP-yoh.svg',
    ],
];

show_page('about_us', [
    'stats' => $stats,
    'team'  => $team,
], 'About Us – CampRent', '/about-us', '');
