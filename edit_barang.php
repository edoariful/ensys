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
$id = (int) ($_GET['id'] ?? 0);

$stmtSel = mysqli_prepare($conn, "SELECT * FROM $T_PRODUCT WHERE $K_PID = ?");
mysqli_stmt_bind_param($stmtSel, "i", $id);
mysqli_stmt_execute($stmtSel);
$query = mysqli_stmt_get_result($stmtSel);
$data  = mysqli_fetch_assoc($query);

if (!$data) {
    header("Location: data_barang.php");
    exit;
}

if (isset($_POST['update'])) {
    $nama   = trim($_POST['nama_barang'] ?? '');
    $stok   = (int) ($_POST['stok'] ?? 0);
    $harga  = (int) ($_POST['harga_satuan'] ?? 0);
    $satuan = trim($_POST['satuan'] ?? '');
    $target = (int) ($_POST['target_harian'] ?? 0);

    $stmtUpd = mysqli_prepare($conn,
        "UPDATE $T_PRODUCT SET
            $K_PNAME = ?,
            $K_PSTOK = ?,
            $K_PHARGA = ?,
            $K_PSATUAN = ?,
            $K_PTARGET = ?
         WHERE $K_PID = ?"
    );
    mysqli_stmt_bind_param($stmtUpd, "siisii", $nama, $stok, $harga, $satuan, $target, $id);

    if (mysqli_stmt_execute($stmtUpd)) {
        header("Location: data_barang.php?pesan=berhasil_update");
        exit;
    } else {
        $error = mysqli_stmt_error($stmtUpd);
    }
    mysqli_stmt_close($stmtUpd);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang – Ensys</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Sora', sans-serif; } .mono { font-family: 'Space Mono', monospace; } </style>
</head>
<body class="bg-slate-950 text-white min-h-screen flex items-center justify-center p-6">

<div class="w-full max-w-lg">
    <div class="mb-6">
        <a href="data_barang.php" class="text-slate-400 hover:text-white text-sm transition flex items-center space-x-2">
            <i class="fas fa-arrow-left"></i><span>Kembali ke Manajemen Stok</span>
        </a>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
        <div class="px-8 py-6 border-b border-slate-800 flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-white"><i class="fas fa-edit mr-2 text-blue-400"></i>Edit Barang</h2>
                <p class="text-slate-400 text-sm mt-1">ID Barang: <span class="mono text-blue-300"><?= htmlspecialchars($id) ?></span></p>
            </div>
        </div>

        <?php if (isset($error)): ?>
        <div class="mx-8 mt-5 flex items-center space-x-2 bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm">
            <i class="fas fa-exclamation-circle"></i><span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" class="px-8 py-6 space-y-5">
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Nama Barang</label>
                <input type="text" name="nama_barang" required value="<?= htmlspecialchars($data[$K_PNAME]) ?>"
                       class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Stok</label>
                    <input type="number" name="stok" required min="0" value="<?= $data[$K_PSTOK] ?>"
                           class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Satuan</label>
                    <input type="text" name="satuan" required value="<?= htmlspecialchars($data[$K_PSATUAN]) ?>"
                           class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Harga Satuan (Rp)</label>
                    <input type="number" name="harga_satuan" required min="0" value="<?= $data[$K_PHARGA] ?>"
                           class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Target Harian</label>
                    <input type="number" name="target_harian" min="0" value="<?= $data[$K_PTARGET] ?? 0 ?>"
                           class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
                </div>
            </div>

            <div class="flex space-x-3 pt-2">
                <a href="data_barang.php" class="flex-1 text-center py-3 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-sm font-semibold transition">Batal</a>
                <button type="submit" name="update" class="flex-1 py-3 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-sm font-bold transition">
                    <i class="fas fa-save mr-2"></i>Update Data
                </button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
