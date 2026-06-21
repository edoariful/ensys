<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || !in_array(strtolower($_SESSION['role']), ['admin', 'manager_produksi'])) {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['username'];
$role     = strtolower($_SESSION['role']);

$query_rekap = mysqli_query($conn, "
    SELECT p.$K_PNAME as nama_barang, p.$K_PHARGA as harga_satuan,
           SUM(l.$K_LQTY) as total_qty,
           (SUM(l.$K_LQTY) * p.$K_PHARGA) as total_pendapatan
    FROM $T_LOG l
    JOIN $T_PRODUCT p ON l.$K_LPID = p.$K_PID
    GROUP BY p.$K_PID
");

$query_total = mysqli_query($conn, "SELECT SUM(l.$K_LQTY * p.$K_PHARGA) as grand_total FROM $T_LOG l JOIN $T_PRODUCT p ON l.$K_LPID = p.$K_PID");
$res_total   = mysqli_fetch_assoc($query_total);
$grand_total = $res_total['grand_total'] ?? 0;

$query_qty = mysqli_query($conn, "SELECT SUM($K_LQTY) as total_qty FROM $T_LOG");
$res_qty   = mysqli_fetch_assoc($query_qty);
$total_qty = $res_qty['total_qty'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bulanan – Ensys</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sora', sans-serif; }
        .mono { font-family: 'Space Mono', monospace; }
        .row-hover:hover td { background: rgba(59,130,246,.05); }
        @media print {
            aside, .no-print { display: none !important; }
            body { background: white !important; color: black !important; }
            .print-area { padding: 0 !important; }
        }
    </style>
</head>
<body class="bg-slate-950 text-white min-h-screen">
<div class="flex min-h-screen">

    <!-- SIDEBAR -->
    <aside class="w-64 bg-slate-900 border-r border-slate-800 flex flex-col justify-between shrink-0 min-h-screen no-print">
        <div>
            <div class="px-6 py-7 border-b border-slate-800">
                <h2 class="text-xl font-black tracking-widest text-blue-400 mono">ENSYS</h2>
                <p class="text-[10px] text-slate-500 mt-1 uppercase tracking-wider">Inventori Produksi</p>
            </div>
            <div class="px-5 py-4 border-b border-slate-800 bg-slate-800/40">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 rounded-full bg-amber-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <?= strtoupper(substr($username, 0, 1)) ?>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate"><?= htmlspecialchars($username) ?></p>
                        <span class="text-[10px] font-mono bg-amber-500/20 text-amber-300 px-1.5 py-0.5 rounded uppercase"><?= htmlspecialchars($role) ?></span>
                    </div>
                </div>
            </div>
            <nav class="px-4 py-5 space-y-2">
                <a href="index.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-home w-5 text-center text-slate-500"></i><span>Dashboard Utama</span>
                </a>
                <a href="laporan.php" class="flex items-center space-x-3 px-4 py-3 bg-amber-600 text-white rounded-xl font-semibold text-sm transition">
                    <i class="fas fa-file-invoice-dollar w-5 text-center"></i><span>Laporan Bulanan</span>
                </a>
                <a href="analisis.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-chart-line w-5 text-center text-indigo-400"></i><span>Grafik Performa</span>
                </a>
            </nav>
        </div>
        <div class="px-4 py-5 border-t border-slate-800">
            <a href="logout.php" class="flex items-center space-x-3 px-4 py-3 text-red-400 hover:bg-red-500/10 rounded-xl text-sm transition">
                <i class="fas fa-sign-out-alt w-5 text-center"></i><span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- KONTEN -->
    <main class="flex-1 p-8 overflow-y-auto print-area">
        <div class="max-w-5xl mx-auto space-y-6">

            <!-- HEADER -->
            <div class="flex items-start justify-between">
                <div>
                    <h1 class="text-3xl font-extrabold text-white">Laporan Rekapitulasi</h1>
                    <p class="text-slate-400 mt-1 text-sm"><i class="fas fa-calendar mr-1 text-amber-400"></i><?= date('d F Y') ?></p>
                </div>
                <button onclick="window.print()"
                        class="no-print flex items-center space-x-2 bg-amber-600 hover:bg-amber-500 text-white font-bold px-5 py-3 rounded-xl transition text-sm">
                    <i class="fas fa-print"></i><span>Cetak Laporan</span>
                </button>
            </div>

            <!-- STAT CARDS -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="bg-slate-900 border border-emerald-500/20 rounded-2xl p-6">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Total Nilai Produksi</p>
                    <p class="text-3xl font-black mono text-emerald-400">Rp <?= number_format($grand_total, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-2">Akumulasi seluruh periode</p>
                    <div class="h-0.5 bg-emerald-500/30 rounded-full mt-4"></div>
                </div>
                <div class="bg-slate-900 border border-blue-500/20 rounded-2xl p-6">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Total Unit Diproduksi</p>
                    <p class="text-3xl font-black mono text-blue-400"><?= number_format($total_qty, 0, ',', '.') ?> <span class="text-lg text-slate-400 font-normal">Pcs</span></p>
                    <p class="text-slate-500 text-xs mt-2">Akumulasi seluruh periode</p>
                    <div class="h-0.5 bg-blue-500/30 rounded-full mt-4"></div>
                </div>
            </div>

            <!-- TABEL -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-800">
                    <h3 class="font-bold text-white"><i class="fas fa-table mr-2 text-amber-400"></i>Detail Per Produk</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-800/60 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                <th class="px-6 py-4 text-left">Nama Barang</th>
                                <th class="px-6 py-4 text-right">Harga Satuan</th>
                                <th class="px-6 py-4 text-center">Total Produksi</th>
                                <th class="px-6 py-4 text-right">Sub-Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php if ($query_rekap && mysqli_num_rows($query_rekap) > 0):
                                while ($row = mysqli_fetch_assoc($query_rekap)): ?>
                            <tr class="row-hover transition">
                                <td class="px-6 py-4 font-semibold text-white"><?= htmlspecialchars($row['nama_barang']) ?></td>
                                <td class="px-6 py-4 text-right mono text-slate-300">Rp <?= number_format($row['harga_satuan'], 0, ',', '.') ?></td>
                                <td class="px-6 py-4 text-center">
                                    <span class="mono font-black text-blue-400 bg-blue-500/15 px-3 py-1 rounded-lg"><?= number_format($row['total_qty'], 0, ',', '.') ?></span>
                                </td>
                                <td class="px-6 py-4 text-right mono font-bold text-emerald-400">Rp <?= number_format($row['total_pendapatan'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="4" class="px-6 py-14 text-center text-slate-500 italic">Belum ada data produksi.</td></tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-800/40 border-t border-slate-700">
                                <td colspan="3" class="px-6 py-4 font-bold text-slate-300 text-right">GRAND TOTAL</td>
                                <td class="px-6 py-4 text-right mono font-black text-emerald-400 text-base">Rp <?= number_format($grand_total, 0, ',', '.') ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
