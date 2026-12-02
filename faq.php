<?php
// faq.php - halaman Frequently Asked Questions CampRent.

require_once __DIR__ . '/includes/view.php';

// Kategori FAQ.
$faq_categories = [
    [
        'slug' => 'semua',
        'label' => 'Semua',
        'active' => true,
    ],
    [
        'slug' => 'pemesanan',
        'label' => 'Pemesanan',
        'active' => false,
    ],
    [
        'slug' => 'jaminan-syarat',
        'label' => 'Jaminan & Syarat',
        'active' => false,
    ],
    [
        'slug' => 'pengembalian',
        'label' => 'Pengembalian',
        'active' => false,
    ],
    [
        'slug' => 'perawatan-alat',
        'label' => 'Perawatan Alat',
        'active' => false,
    ],
];

// Daftar pertanyaan dan jawaban FAQ.
$faq_items = [
    [
        'id' => 'faq-pemesanan-1',
        'category' => 'pemesanan',
        'category_label' => 'Pemesanan',
        'question' => 'Bagaimana cara memesan alat camping di CampRent?',
        'answer' => 'Pilih perlengkapan yang dibutuhkan melalui halaman Product, lalu klik Add to Cart. Atur jumlah unit dan durasi sewa di keranjang. Setelah itu, lengkapi data penyewaan, pilih tanggal pengambilan serta cabang Yogyakarta yang tersedia, kemudian ikuti instruksi checkout. Saat mengambil alat, tunjukkan identitas asli dan periksa kelengkapan alat bersama petugas.',
        'keywords' => 'pesan booking product add to cart keranjang checkout tanggal cabang pengambilan',
    ],
    [
        'id' => 'faq-pemesanan-2',
        'category' => 'pemesanan',
        'category_label' => 'Pemesanan',
        'question' => 'Bagaimana perhitungan 1 hari sewa di CampRent?',
        'answer' => 'Durasi sewa dihitung berdasarkan 24 jam untuk setiap 1 hari. Contohnya, jika alat diambil pada pukul 10.00, satu hari sewa berakhir pada pukul 10.00 keesokan harinya.',
        'keywords' => 'durasi sewa hitungan hari 24 jam waktu ambil',
    ],
    [
        'id' => 'faq-jaminan-1',
        'category' => 'jaminan-syarat',
        'category_label' => 'Jaminan & Syarat',
        'question' => 'Apa syarat jaminan yang harus dibawa saat mengambil alat?',
        'answer' => 'Penyewa wajib membawa dan menyerahkan satu identitas asli yang masih berlaku, yaitu e-KTP, SIM, atau KTM Yogyakarta. Identitas tersebut dititipkan selama masa peminjaman dan dikembalikan setelah proses pengembalian alat selesai.',
        'keywords' => 'jaminan syarat identitas ktp sim ktm kartu tanda mahasiswa dokumen',
    ],
    [
        'id' => 'faq-jaminan-2',
        'category' => 'jaminan-syarat',
        'category_label' => 'Jaminan & Syarat',
        'question' => 'Apakah harus membayar DP saat booking?',
        'answer' => 'Ketentuan pembayaran atau DP mengikuti informasi yang ditampilkan pada proses checkout dan konfirmasi pemesanan. Jika informasi DP belum tercantum atau masih belum jelas, silakan hubungi Tim Support CampRent sebelum menyelesaikan booking.',
        'keywords' => 'dp down payment uang muka pembayaran booking bayar pemesanan',
    ],
    [
        'id' => 'faq-pengembalian-1',
        'category' => 'pengembalian',
        'category_label' => 'Pengembalian',
        'question' => 'Apakah CampRent melayani antar-jemput alat di Yogyakarta?',
        'answer' => 'Informasi ketersediaan layanan antar-jemput perlu dikonfirmasi terlebih dahulu kepada Tim Support CampRent karena dapat bergantung pada lokasi dan jadwal. Kamu juga dapat memilih cabang Yogyakarta yang tersedia saat mengisi data penyewaan.',
        'keywords' => 'antar jemput delivery pickup pengambilan pengembalian yogyakarta cabang',
    ],
    [
        'id' => 'faq-pengembalian-2',
        'category' => 'pengembalian',
        'category_label' => 'Pengembalian',
        'question' => 'Bagaimana jika pengembalian alat terlambat dari jadwal?',
        'answer' => 'Segera hubungi Tim Support CampRent jika kamu memperkirakan akan terlambat. Perhitungan sewa adalah 24 jam per hari. Keterlambatan lebih dari 2 jam tanpa konfirmasi dikenakan tarif tambahan sebesar 1 hari sewa.',
        'keywords' => 'terlambat telat jadwal pengembalian perpanjangan denda biaya tambahan',
    ],
    [
        'id' => 'faq-perawatan-1',
        'category' => 'perawatan-alat',
        'category_label' => 'Perawatan Alat',
        'question' => 'Apakah alat harus dicuci dulu sebelum dikembalikan?',
        'answer' => 'Alat tidak perlu dicuci sebelum dikembalikan. Namun, bersihkan sisa makanan pada peralatan masak dan pastikan tenda tidak disimpan dalam keadaan basah terlalu lama agar kondisinya tetap terjaga.',
        'keywords' => 'cuci bersihkan kebersihan perawatan tenda alat masak basah',
    ],
    [
        'id' => 'faq-perawatan-2',
        'category' => 'perawatan-alat',
        'category_label' => 'Perawatan Alat',
        'question' => 'Bagaimana jika ada bagian alat yang rusak atau hilang saat mendaki?',
        'answer' => 'Segera informasikan kondisi alat kepada Tim Support CampRent dan jelaskan bagian yang rusak atau hilang. Saat pengembalian, sampaikan juga kepada petugas agar kondisi dan kelengkapan alat dapat diperiksa bersama. Penanganan selanjutnya akan dikonfirmasi oleh petugas.',
        'keywords' => 'rusak hilang kerusakan bagian alat perlengkapan mendaki lapor',
    ],
];

// Tampilkan halaman melalui layout utama CampRent.
show_page(
    'faq',
    [
        'faq_categories' => $faq_categories,
        'faq_items' => $faq_items,
    ],
    'FAQ – CampRent',
    '/faq',
    ''
);