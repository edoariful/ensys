<?php
session_start();
include 'koneksi.php';

$allowed = ['admin', 'logistik', 'warehouse'];
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed)) {
    header("Location: index.php");
    exit;
}

$role     = $_SESSION['role'];
$username = $_SESSION['username'];
$pesan    = $_GET['pesan'] ?? '';

$query = mysqli_query($conn, "SELECT * FROM $T_PRODUCT ORDER BY $K_PID DESC");

// Hitung ringkasan
$qRing = mysqli_query($conn, "SELECT COUNT(*) as total_jenis, SUM($K_PSTOK) as total_stok, SUM($K_PSTOK * $K_PHARGA) as total_nilai FROM $T_PRODUCT");
$ring  = mysqli_fetch_assoc($qRing);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Stok – Ensys</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sora', sans-serif; }
        .mono { font-family: 'Space Mono', monospace; }
        .row-hover:hover td { background: rgba(59,130,246,.05); }
    </style>
</head>
<body class="bg-slate-950 text-white min-h-screen">

<div class="flex min-h-screen">

    <!-- SIDEBAR -->
    <aside class="w-64 bg-slate-900 border-r border-slate-800 flex flex-col justify-between shrink-0 min-h-screen">
        <div>
            <div class="px-6 py-7 border-b border-slate-800">
                <h2 class="text-xl font-black tracking-widest text-blue-400 mono">ENSYS</h2>
                <p class="text-[10px] text-slate-500 mt-1 uppercase tracking-wider">Inventori Produksi</p>
            </div>
            <div class="px-5 py-4 border-b border-slate-800 bg-slate-800/40">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 rounded-full bg-emerald-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <?= strtoupper(substr($username, 0, 1)) ?>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate"><?= htmlspecialchars($username) ?></p>
                        <span class="text-[10px] font-mono bg-emerald-500/20 text-emerald-300 px-1.5 py-0.5 rounded uppercase">
                            <?= htmlspecialchars($role) ?>
                        </span>
                    </div>
                </div>
            </div>
            <nav class="px-4 py-5 space-y-2">
                <a href="index.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-home w-5 text-center text-slate-500"></i><span>Dashboard Utama</span>
                </a>
                <a href="data_barang.php" class="flex items-center space-x-3 px-4 py-3 bg-emerald-600 text-white rounded-xl font-semibold text-sm transition">
                    <i class="fas fa-boxes w-5 text-center"></i><span>Manajemen Stok</span>
                </a>
                <?php if (in_array($role, ['admin', 'logistik'])): ?>
                <a href="tambah_barang.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-plus-circle w-5 text-center text-blue-400"></i><span>Tambah Barang</span>
                </a>
                <?php endif; ?>
            </nav>
        </div>
        <div class="px-4 py-5 border-t border-slate-800">
            <a href="logout.php" class="flex items-center space-x-3 px-4 py-3 text-red-400 hover:bg-red-500/10 rounded-xl text-sm transition">
                <i class="fas fa-sign-out-alt w-5 text-center"></i><span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- KONTEN -->
    <main class="flex-1 p-8 overflow-y-auto">
        <div class="max-w-6xl mx-auto space-y-6">

            <!-- HEADER -->
            <div class="flex items-start justify-between">
                <div>
                    <h1 class="text-3xl font-extrabold text-white">Manajemen Stok</h1>
                    <p class="text-slate-400 mt-1 text-sm">Kelola data barang dan stok gudang</p>
                </div>
                <?php if (in_array($role, ['admin', 'logistik'])): ?>
                <a href="tambah_barang.php" class="flex items-center space-x-2 bg-blue-600 hover:bg-blue-500 text-white font-bold px-5 py-3 rounded-xl transition text-sm">
                    <i class="fas fa-plus"></i><span>Tambah Barang</span>
                </a>
                <?php endif; ?>
            </div>

            <!-- ALERT -->
            <?php if ($pesan === 'berhasil_update'): ?>
            <div class="flex items-center space-x-3 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 px-5 py-3 rounded-xl text-sm font-semibold">
                <i class="fas fa-check-circle"></i><span>Data barang berhasil diperbarui!</span>
            </div>
            <?php elseif ($pesan === 'berhasil_hapus'): ?>
            <div class="flex items-center space-x-3 bg-red-500/10 border border-red-500/30 text-red-400 px-5 py-3 rounded-xl text-sm font-semibold">
                <i class="fas fa-trash"></i><span>Data barang berhasil dihapus.</span>
            </div>
            <?php elseif ($pesan === 'berhasil_tambah'): ?>
            <div class="flex items-center space-x-3 bg-blue-500/10 border border-blue-500/30 text-blue-400 px-5 py-3 rounded-xl text-sm font-semibold">
                <i class="fas fa-box"></i><span>Barang baru berhasil ditambahkan!</span>
            </div>
            <?php endif; ?>

            <!-- STAT CARDS -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Total Jenis Barang</p>
                    <p class="text-4xl font-black mono text-white"><?= $ring['total_jenis'] ?? 0 ?></p>
                    <p class="text-slate-500 text-xs mt-1">Item terdaftar</p>
                    <div class="h-0.5 bg-blue-500/40 rounded-full mt-4"></div>
                </div>
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Total Stok</p>
                    <p class="text-4xl font-black mono text-amber-400"><?= number_format($ring['total_stok'] ?? 0, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-1">Unit keseluruhan</p>
                    <div class="h-0.5 bg-amber-500/40 rounded-full mt-4"></div>
                </div>
                <?php if (in_array($role, ['admin', 'logistik'])): ?>
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Estimasi Nilai</p>
                    <p class="text-2xl font-black mono text-emerald-400">Rp <?= number_format($ring['total_nilai'] ?? 0, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-1">Total nilai inventori</p>
                    <div class="h-0.5 bg-emerald-500/40 rounded-full mt-4"></div>
                </div>
                <?php else: ?>
                <div class="bg-slate-800/50 border border-slate-700 rounded-2xl p-6">
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-3">Estimasi Nilai</p>
                    <div class="flex items-center space-x-2 text-slate-500 mt-2">
                        <i class="fas fa-lock text-sm"></i>
                        <span class="text-sm italic">Terkunci</span>
                    </div>
                    <div class="h-0.5 bg-slate-700 rounded-full mt-4"></div>
                </div>
                <?php endif; ?>
            </div>

            <!-- TABEL -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-800">
                    <h3 class="font-bold text-white"><i class="fas fa-boxes mr-2 text-emerald-400"></i>Daftar Barang</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-800/60 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                <th class="px-6 py-4 text-left">Nama Barang</th>
                                <th class="px-6 py-4 text-center">Stok</th>
                                <th class="px-6 py-4 text-center">Satuan</th>
                                <th class="px-6 py-4 text-right">Harga Satuan</th>
                                <th class="px-6 py-4 text-right">Nilai Stok</th>
                                <?php if (in_array($role, ['admin', 'logistik'])): ?>
                                <th class="px-6 py-4 text-center">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php
                            mysqli_data_seek($query, 0);
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($query)):
                                $nilai = $row[$K_PSTOK] * $row[$K_PHARGA];
                                $stokClass = $row[$K_PSTOK] < 10 ? 'bg-red-500/15 text-red-400' : 'bg-blue-500/15 text-blue-400';
                            ?>
                            <tr class="row-hover transition">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-white"><?= htmlspecialchars($row[$K_PNAME]) ?></p>
                                    <p class="text-xs text-slate-500 mono">ID: <?= $row[$K_PID] ?></p>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="mono font-black text-base px-3 py-1 rounded-lg <?= $stokClass ?>">
                                        <?= number_format($row[$K_PSTOK], 0, ',', '.') ?>
                                    </span>
                                    <?php if ($row[$K_PSTOK] < 10): ?>
                                    <p class="text-[10px] text-red-400 mt-1">⚠ Stok rendah</p>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-center text-slate-400"><?= htmlspecialchars($row[$K_PSATUAN]) ?></td>
                                <td class="px-6 py-4 text-right mono text-slate-300">Rp <?= number_format($row[$K_PHARGA], 0, ',', '.') ?></td>
                                <td class="px-6 py-4 text-right mono font-semibold text-emerald-400">
                                    <?php if (in_array($role, ['admin', 'logistik'])): ?>
                                        Rp <?= number_format($nilai, 0, ',', '.') ?>
                                    <?php else: ?>
                                        <span class="text-slate-600">–</span>
                                    <?php endif; ?>
                                </td>
                                <?php if (in_array($role, ['admin', 'logistik'])): ?>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center space-x-2">
                                        <a href="edit_barang.php?id=<?= $row[$K_PID] ?>"
                                           class="w-8 h-8 bg-blue-500/15 hover:bg-blue-500/30 text-blue-400 rounded-lg flex items-center justify-center transition" title="Edit">
                                            <i class="fas fa-edit text-xs"></i>
                                        </a>
                                        <a href="hapus_barang.php?id=<?= $row[$K_PID] ?>"
                                           onclick="return confirm('Yakin hapus barang ini?')"
                                           class="w-8 h-8 bg-red-500/15 hover:bg-red-500/30 text-red-400 rounded-lg flex items-center justify-center transition" title="Hapus">
                                            <i class="fas fa-trash text-xs"></i>
                                        </a>
                                    </div>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</div>

</body>
</html>
