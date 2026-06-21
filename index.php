<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['username']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$role = strtolower($_SESSION['role']);

$qBarang = mysqli_query($conn, "SELECT COUNT(*) as total FROM produk");
$dataBarang = mysqli_fetch_assoc($qBarang);
$totalJenis = $dataBarang['total'] ?? 0;

$qStok = mysqli_query($conn, "SELECT SUM(stok) as total_stok, SUM(stok * harga_satuan) as total_nilai FROM produk");
if (!$qStok) { $totalStok = 0; $totalNilai = 0; }
else { $dataStok = mysqli_fetch_assoc($qStok); $totalStok = $dataStok['total_stok'] ?? 0; $totalNilai = $dataStok['total_nilai'] ?? 0; }

$tabelBarang = mysqli_query($conn, "SELECT * FROM produk ORDER BY id_produk DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – Ensys</title>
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
                    <div class="w-9 h-9 rounded-full bg-blue-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <?= strtoupper(substr($username, 0, 1)) ?>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate"><?= htmlspecialchars($username) ?></p>
                        <span class="text-[10px] font-mono bg-blue-500/20 text-blue-300 px-1.5 py-0.5 rounded uppercase"><?= htmlspecialchars($role) ?></span>
                    </div>
                </div>
            </div>
            <nav class="px-4 py-5 space-y-2">
                <a href="index.php" class="flex items-center space-x-3 px-4 py-3 bg-blue-600 text-white rounded-xl font-semibold text-sm transition">
                    <i class="fas fa-home w-5 text-center"></i><span>Dashboard</span>
                </a>

                <?php if (in_array($role, ['admin', 'manager_produksi', 'operator_produksi'])): ?>
                <a href="input_produksi.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-plus-circle w-5 text-center text-blue-400"></i><span>Input Produksi</span>
                </a>
                <?php endif; ?>

                <?php if (in_array($role, ['operator_produksi'])): ?>
                <a href="dashboard_operator.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-gauge-high w-5 text-center text-emerald-400"></i><span>Dashboard Operator</span>
                </a>
                <?php endif; ?>

                <?php if (in_array($role, ['qc'])): ?>
                <a href="dashboard_qc.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-shield-halved w-5 text-center text-red-400"></i><span>Dashboard QC</span>
                </a>
                <?php endif; ?>

                <?php if (in_array($role, ['admin', 'logistik', 'warehouse'])): ?>
                <a href="data_barang.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-boxes w-5 text-center text-emerald-400"></i><span>Manajemen Stok</span>
                </a>
                <?php endif; ?>

                <?php if (in_array($role, ['admin', 'qc', 'operator_qc'])): ?>
                <a href="reject.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-ban w-5 text-center text-red-400"></i><span>Input Produk Reject</span>
                </a>
                <?php endif; ?>

                <?php if (in_array($role, ['admin', 'manager_produksi'])): ?>
                <div class="pt-3 pb-1 text-[9px] font-bold text-slate-600 uppercase tracking-widest px-2">Laporan</div>
                <a href="laporan.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-file-invoice-dollar w-5 text-center text-amber-400"></i><span>Laporan Bulanan</span>
                </a>
                <a href="analisis.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-chart-line w-5 text-center text-indigo-400"></i><span>Grafik Performa</span>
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
        <div class="max-w-6xl mx-auto space-y-7">

            <div>
                <h1 class="text-3xl font-extrabold text-white">Selamat Datang, <?= htmlspecialchars($username) ?>!</h1>
                <p class="text-slate-400 mt-1 text-sm"><i class="fas fa-calendar-day mr-1 text-blue-400"></i><?= date('l, d F Y') ?></p>
            </div>

            <!-- STAT CARDS -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 hover:-translate-y-1 transition duration-200">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Total Jenis Barang</p>
                        <span class="w-9 h-9 bg-blue-500/15 rounded-xl flex items-center justify-center">
                            <i class="fas fa-box text-blue-400 text-sm"></i>
                        </span>
                    </div>
                    <p class="text-5xl font-black mono text-white"><?= $totalJenis ?></p>
                    <p class="text-slate-500 text-xs mt-2">Item terdaftar</p>
                    <div class="h-0.5 bg-blue-500/40 rounded-full mt-5"></div>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 hover:-translate-y-1 transition duration-200">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Total Stok Item</p>
                        <span class="w-9 h-9 bg-amber-500/15 rounded-xl flex items-center justify-center">
                            <i class="fas fa-cubes text-amber-400 text-sm"></i>
                        </span>
                    </div>
                    <p class="text-5xl font-black mono text-amber-400"><?= number_format($totalStok, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-2">Pcs keseluruhan</p>
                    <div class="h-0.5 bg-amber-500/40 rounded-full mt-5"></div>
                </div>

                <?php if (in_array($role, ['admin', 'manager_produksi', 'logistik', 'warehouse'])): ?>
                <div class="bg-slate-900 border border-emerald-500/20 rounded-2xl p-6 hover:-translate-y-1 transition duration-200">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Estimasi Nilai Barang</p>
                        <span class="w-9 h-9 bg-emerald-500/15 rounded-xl flex items-center justify-center">
                            <i class="fas fa-sack-dollar text-emerald-400 text-sm"></i>
                        </span>
                    </div>
                    <p class="text-2xl font-black mono text-emerald-400">Rp <?= number_format($totalNilai, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-2">Total nilai inventori</p>
                    <div class="h-0.5 bg-emerald-500/40 rounded-full mt-5"></div>
                </div>
                <?php else: ?>
                <div class="bg-slate-800/50 border border-slate-700 rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Estimasi Nilai Barang</p>
                        <span class="w-9 h-9 bg-slate-700 rounded-xl flex items-center justify-center">
                            <i class="fas fa-lock text-slate-500 text-sm"></i>
                        </span>
                    </div>
                    <div class="flex items-center space-x-2 text-slate-500 mt-2">
                        <i class="fas fa-lock text-sm"></i>
                        <span class="text-sm italic">Terkunci untuk internal manajemen</span>
                    </div>
                    <div class="h-0.5 bg-slate-700 rounded-full mt-5"></div>
                </div>
                <?php endif; ?>
            </div>

            <!-- TABEL MONITORING -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-800">
                    <h3 class="font-bold text-white"><i class="fas fa-warehouse mr-2 text-blue-400"></i>Monitoring Stok Gudang</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Data stok barang terkini di gudang</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-800/60 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                <th class="px-6 py-4 text-left">Nama Barang</th>
                                <th class="px-6 py-4 text-center">Jumlah Stok</th>
                                <th class="px-6 py-4 text-center">Satuan</th>
                                <th class="px-6 py-4 text-right">Harga Satuan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php if ($tabelBarang && mysqli_num_rows($tabelBarang) > 0):
                                while ($row = mysqli_fetch_assoc($tabelBarang)): ?>
                            <tr class="row-hover transition">
                                <td class="px-6 py-4 font-semibold text-white"><?= htmlspecialchars($row['nama_produk']) ?></td>
                                <td class="px-6 py-4 text-center">
                                    <span class="mono font-black text-blue-400 bg-blue-500/15 px-3 py-1 rounded-lg text-sm"><?= number_format($row['stok'], 0, ',', '.') ?></span>
                                </td>
                                <td class="px-6 py-4 text-center text-slate-400"><?= htmlspecialchars($row['satuan']) ?></td>
                                <td class="px-6 py-4 text-right mono text-slate-300">Rp <?= number_format($row['harga_satuan'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr>
                                <td colspan="4" class="px-6 py-14 text-center text-slate-500 italic">Belum ada data barang.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
