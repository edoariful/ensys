<?php
session_start();
include 'koneksi.php';

$allowed = ['admin', 'logistik'];
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed)) {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['username'];
$role     = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim($_POST['nama_barang'] ?? '');
    $stok   = (int) ($_POST['stok'] ?? 0);
    $satuan = trim($_POST['satuan'] ?? '');
    $harga  = (int) ($_POST['harga_satuan'] ?? 0);
    $target = (int) ($_POST['target_harian'] ?? 0);

    $stmt = mysqli_prepare($conn,
        "INSERT INTO $T_PRODUCT ($K_PNAME, $K_PSTOK, $K_PSATUAN, $K_PHARGA, $K_PTARGET)
         VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "sisii", $nama, $stok, $satuan, $harga, $target);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: data_barang.php?pesan=berhasil_tambah");
        exit;
    } else {
        $error = mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang – Ensys</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Sora', sans-serif; } </style>
</head>
<body class="bg-slate-950 text-white min-h-screen flex items-center justify-center p-6">

<div class="w-full max-w-lg">
    <div class="mb-6">
        <a href="data_barang.php" class="text-slate-400 hover:text-white text-sm transition flex items-center space-x-2">
            <i class="fas fa-arrow-left"></i><span>Kembali ke Manajemen Stok</span>
        </a>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
        <div class="px-8 py-6 border-b border-slate-800">
            <h2 class="text-xl font-bold text-white"><i class="fas fa-plus-circle mr-2 text-blue-400"></i>Tambah Barang Baru</h2>
            <p class="text-slate-400 text-sm mt-1">Isi semua field untuk menambah data barang</p>
        </div>

        <?php if (isset($error)): ?>
        <div class="mx-8 mt-5 flex items-center space-x-2 bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm">
            <i class="fas fa-exclamation-circle"></i><span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" class="px-8 py-6 space-y-5">
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Nama Barang</label>
                <input type="text" name="nama_barang" required placeholder="Contoh: Kabel Body A-1"
                       class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Stok Awal</label>
                    <input type="number" name="stok" value="0" min="0" required
                           class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Satuan</label>
                    <input type="text" name="satuan" required placeholder="Pcs / Box / Kg"
                           class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Harga Satuan (Rp)</label>
                    <input type="number" name="harga_satuan" required min="0" placeholder="25000"
                           class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Target Harian</label>
                    <input type="number" name="target_harian" value="0" min="0"
                           class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
                </div>
            </div>

            <div class="flex space-x-3 pt-2">
                <a href="data_barang.php" class="flex-1 text-center py-3 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm font-semibold transition">Batal</a>
                <button type="submit" class="flex-1 py-3 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-sm font-bold transition">
                    <i class="fas fa-save mr-2"></i>Simpan Barang
                </button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
