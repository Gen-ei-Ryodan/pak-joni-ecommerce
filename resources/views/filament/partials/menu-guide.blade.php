@php
    $path = request()->path();
    $descriptions = [
        'orders' => 'Pantau pesanan, status pembayaran, pengiriman, dan dokumen transaksi.',
        'credit-applications' => 'Kelola simulasi kredit, dokumen, keputusan leasing, dan pembayaran.',
        'customers' => 'Lihat dan kelola data pelanggan yang terdaftar.',
        'users' => 'Kelola akun admin dan akses pengguna.',
        'roles' => 'Atur peran dan izin menu bagi admin.',
        'product-promotions' => 'Atur potongan harga produk dan periode berlakunya.',
        'items' => 'Kelola produk, kategori, harga, dan gambar. Ubah jumlah stok di aplikasi Stock Jomoto.',
        'categories' => 'Kelola kategori produk sesuai jenis yang dipilih.',
        'category-types' => 'Kelola jenis produk yang tersedia pada katalog.',
        'brands' => 'Kelola merek yang digunakan pada produk.',
        'parts' => 'Kelola data sparepart dan varian. Ubah jumlah stok di aplikasi Stock Jomoto.',
        'part-categories' => 'Kelola kategori sparepart.',
        'vouchers' => 'Kelola kode voucher dan ketentuan penggunaannya.',
        'price-lists' => 'Kelola dokumen daftar harga yang ditampilkan di situs.',
        'part-catalogs' => 'Kelola dokumen katalog sparepart.',
        'banners' => 'Kelola gambar banner yang ditampilkan di situs.',
        'promo-banners' => 'Kelola banner promosi pada situs.',
        'launching-banners' => 'Kelola banner peluncuran produk.',
        'activity-banners' => 'Kelola banner aktivitas.',
        'hero-videos' => 'Kelola video utama situs.',
        'news' => 'Kelola berita untuk pengunjung situs.',
        'events' => 'Kelola informasi acara.',
        'careers' => 'Kelola informasi lowongan kerja.',
        'internal-activities' => 'Kelola konten kegiatan internal.',
        'showroom-galleries' => 'Kelola gambar dan informasi showroom.',
        'why-choose-us' => 'Kelola informasi keunggulan Jomoto Center.',
        'store-addresses' => 'Kelola alamat toko untuk transaksi dan informasi situs.',
        'maps-locations' => 'Kelola lokasi pada peta.',
        'quotation-requests' => 'Tinjau permintaan penawaran dari pelanggan.',
        'dealers' => 'Kelola informasi dealer.',
        'reports' => 'Pantau laporan penjualan, produk, pembayaran, dan pelanggan.',
        'about-us' => 'Kelola informasi tentang Jomoto Center.',
    ];
    $segments = explode('/', $path);
    $section = $segments[1] ?? '';
    $description = $path === 'admin' ? 'Lihat ringkasan aktivitas dan akses menu administrasi.' : ($descriptions[$section] ?? 'Kelola data pada menu ini sesuai izin akun Anda.');
@endphp
<p style="margin-top:6px;color:#64748b;font-size:14px;line-height:1.5">{{ $description }} <a href="{{ asset('panduan-jomoto-center.html') }}" target="_blank" rel="noopener" style="color:#c2410c;text-decoration:underline">Lihat panduan penggunaan</a></p>
