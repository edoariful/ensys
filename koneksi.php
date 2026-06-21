<?php
date_default_timezone_set('Asia/Jakarta');
$host = "localhost";
$user = "root";
$pass = "";


$db   = "db_monitoring_produksi"; 

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}



// 2. ATUR NAMA TABEL DAN KOLOM JIKA BERBEDA


$T_USER     = "user";         // Nama tabel User/Pengguna
$K_UROLE    = "role";          // Nama kolom Role (spv/operator/produksi/dll)
$K_UNAME    = "username";      // Nama kolom username
$K_UPASS    = "password";      // Nama kolom password

$T_PRODUCT  = "produk";         // Nama tabel Barang/Produk
$K_PID      = "id_produk";      // Nama kolom ID Barang
$K_PNAME    = "nama_produk";    // Nama kolom Nama Barang
$K_PSTOK    = "stok";           // Nama kolom Jumlah Stok
$K_PHARGA   = "harga_satuan";   // Nama kolom Harga Barang
$K_PSATUAN  = "satuan";         // Nama kolom Satuan (Pcs/Box)
$K_PJENIS   = "jenis_produk";  // Nama kolom Jenis/Kategori Produk
$K_PTARGET  = "target_harian";  // Nama kolom Target Harian Produksi


$T_LOG      = "produksi";        // Nama tabel Log Produksi
$K_LPID     = "id_produk";       // Nama kolom ID Barang di tabel log
$K_LQTY     = "jumlah_output"; // Nama kolom Jumlah Produksi
$K_LTGL     = "tanggal_produksi";         // Nama kolom Tanggal Produksi
$K_LID      = "id_produksi";     // Nama kolom ID Produksi (Primary Key)
$K_LSHIFT   = "shift";           // Nama kolom Shift Kerja
$K_LINQTY   = "jumlah_input";    // Nama kolom Jumlah Input Bahan
$K_LSTATUS  = "status_produksi"; // Nama kolom Status Produksi
$K_LTIME    = "cycle_time";      // Nama kolom Waktu Siklus (Cycle Time)
$K_LUSER    = "id_user";         // Nama kolom ID User (Foreign Key)
$K_LSTASIUN = "id_stasiun";      // Nama kolom ID Stasiun (Foreign Key)

$T_LAPORAN      = "laporan_produksi"; // Untuk data ringkasan laporan
$K_LAPID     = "id_laporan";       // Nama kolom ID Laporan (Primary Key)
$K_LAPTGL    = "tanggal_laporan";  // Nama kolom Tanggal Laporan
$K_LAPOUT    = "total_output";     // Nama kolom Total Output
$K_LAPREJ    = "total_reject";     // Nama kolom Total Reject (Produk Cacat)
$K_LAPWIP    = "total_wip";        // Nama kolom Total WIP (Work In Progress)
$K_LAPEFIS   = "efisiensi";        // Nama kolom Persentase Efisiensi
$K_LAPUSER   = "id_user";          // Nama kolom ID User (Foreign Key)

$T_MATERIAL     = "material";         // Untuk master data bahan baku / material
$K_MID       = "id_material";      // Nama kolom ID Material (Primary Key)
$K_MNAME     = "nama_material";    // Nama kolom Nama Material
$K_MJENIS    = "jenis_material";   // Nama kolom Jenis/Kategori Material
$K_MSTOK     = "stok";             // Nama kolom Jumlah Stok Material
$K_MSATUAN   = "satuan";           // Nama kolom Satuan Material (Kg/Gram/Pcs)
$K_MMINSTOK  = "minimum_stok";     // Nama kolom Batas Minimum Stok (Safety Stock)

$T_MAT_MASUK    = "material_masuk";   // Untuk log/catatan material masuk
$K_MMID      = "id_material_masuk"; // Nama kolom ID Transaksi Masuk (Primary Key)
$K_MMTGL     = "tanggal_masuk";     // Nama kolom Tanggal Material Masuk
$K_MMQTY     = "jumlah_input";      // Sesuai kode sebelumnya, tapi di gambar tertulis "jumlah_masuk"
$K_MMSUPPLIER = "supplier";         // Nama kolom Supplier (Bisa ID atau Nama)
$K_MMMID     = "id_material";       // Nama kolom ID Material (Foreign Key)

$T_REJECT = "reject_produk";  // Untuk mencatat produk yang gagal/cacat
$K_REJID     = "id_reject";        // Nama kolom ID Reject (Primary Key)
$K_REJQTY    = "jumlah_reject";    // Nama kolom Jumlah Produk Cacat
$K_REJJENIS  = "jenis_reject";     // Nama kolom Jenis Cacat (misal: Kerusakan Fisik, Salah Ukuran)
$K_REJKET    = "keterangan";       // Nama kolom Keterangan Tambahan
$K_REJTGL    = "tanggal_reject";   // Nama kolom Tanggal Ditemukan Reject
$K_REJLPID   = "id_produksi";      // Nama kolom ID Produksi (Foreign Key ke tabel produksi)
$K_REJSTASID = "id_stasiun";       // Nama kolom ID Stasiun (Foreign Key ke tabel stasiun_kerja)

$T_ROLE         = "role";             // Untuk master data hak akses (admin, spv, dll)
$K_RID       = "id_role";          // Nama kolom ID Role (Primary Key)
$K_RNAME     = "nama_role";        // Nama kolom Nama Role (seperti: ceo, supervisor, produksi)
$K_RDESC     = "deskripsi";        // Nama kolom Keterangan/Deskripsi tentang role tersebut

$T_STASIUN      = "stasiun_kerja";    // Untuk master data stasiun/pos kerja produksi
$K_SID       = "id_stasiun";       // Nama kolom ID Stasiun (Primary Key)
$K_SNAME     = "nama_stasiun";     // Nama kolom Nama Stasiun Kerja (misal: Perakitan, Packing)
$K_SLOKASI   = "lokasi";           // Nama kolom Lokasi/Gedung Stasiun Kerja
$K_SKAPASITAS = "kapasitas";       // Nama kolom Kapasitas Produksi Maksimal Stasiun
$K_SDESC     = "deskripsi";        // Nama kolom Keterangan Tambahan Stasiun Kerja

$T_WIP          = "wip";              // For Work In Progress (produk setengah jadi)
$K_WIPID     = "id_wip";           // Nama kolom ID WIP (Primary Key)
$K_WIPQTY    = "jumlah_wip";       // Nama kolom Jumlah Barang Setengah Jadi
$K_WIPTGL    = "waktu_update";     // Nama kolom Waktu/Tanggal Update Status WIP
$K_WIPLPID   = "id_produksi";      // Nama kolom ID Produksi (Foreign Key ke tabel produksi)
$K_WIPSTASID = "id_stasiun";       // Nama kolom ID Stasiun (Foreign Key ke tabel stasiun_kerja)
?>