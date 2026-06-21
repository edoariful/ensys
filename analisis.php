<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || !in_array(strtolower($_SESSION['role']), ['admin', 'manager_produksi'])) {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['username'];
$role     = strtolower($_SESSION['role']);

$query_grafik = mysqli_query($conn, "SELECT $K_LTGL as tanggal, SUM($K_LQTY) as total FROM $T_LOG GROUP BY $K_LTGL ORDER BY $K_LTGL ASC LIMIT 7");
$labels = []; $data_produksi = [];
while ($row = mysqli_fetch_assoc($query_grafik)) {
    $labels[]        = date('d M', strtotime($row['tanggal']));
    $data_produksi[] = (int) $row['total'];
}

$total_produksi = array_sum($data_produksi);
$max_produksi   = !empty($data_produksi) ? max($data_produksi) : 0;
$avg_produksi   = count($data_produksi) > 0 ? round($total_produksi / count($data_produksi)) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grafik Performa – Ensys</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sora', sans-serif; }
        .mono { font-family: 'Space Mono', monospace; }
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
                    <div class="w-9 h-9 rounded-full bg-indigo-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <?= strtoupper(substr($username, 0, 1)) ?>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate"><?= htmlspecialchars($username) ?></p>
                        <span class="text-[10px] font-mono bg-indigo-500/20 text-indigo-300 px-1.5 py-0.5 rounded uppercase"><?= htmlspecialchars($role) ?></span>
                    </div>
                </div>
            </div>
            <nav class="px-4 py-5 space-y-2">
                <a href="index.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-home w-5 text-center text-slate-500"></i><span>Dashboard Utama</span>
                </a>
                <a href="laporan.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-file-invoice-dollar w-5 text-center text-amber-400"></i><span>Laporan Bulanan</span>
                </a>
                <a href="analisis.php" class="flex items-center space-x-3 px-4 py-3 bg-indigo-600 text-white rounded-xl font-semibold text-sm transition">
                    <i class="fas fa-chart-line w-5 text-center"></i><span>Grafik Performa</span>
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
    <main class="flex-1 p-8 overflow-y-auto">
        <div class="max-w-5xl mx-auto space-y-6">

            <!-- HEADER -->
            <div>
                <h1 class="text-3xl font-extrabold text-white">Grafik Performa Produksi</h1>
                <p class="text-slate-400 mt-1 text-sm"><i class="fas fa-calendar mr-1 text-indigo-400"></i>7 hari terakhir</p>
            </div>

            <!-- STAT CARDS -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="bg-slate-900 border border-blue-500/20 rounded-2xl p-6">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Total Produksi</p>
                    <p class="text-4xl font-black mono text-blue-400"><?= number_format($total_produksi, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-2">Unit (7 hari terakhir)</p>
                    <div class="h-0.5 bg-blue-500/30 rounded-full mt-4"></div>
                </div>
                <div class="bg-slate-900 border border-emerald-500/20 rounded-2xl p-6">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Produksi Terbanyak</p>
                    <p class="text-4xl font-black mono text-emerald-400"><?= number_format($max_produksi, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-2">Unit (hari terbaik)</p>
                    <div class="h-0.5 bg-emerald-500/30 rounded-full mt-4"></div>
                </div>
                <div class="bg-slate-900 border border-indigo-500/20 rounded-2xl p-6">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Rata-rata Harian</p>
                    <p class="text-4xl font-black mono text-indigo-400"><?= number_format($avg_produksi, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-2">Unit per hari</p>
                    <div class="h-0.5 bg-indigo-500/30 rounded-full mt-4"></div>
                </div>
            </div>

            <!-- CHART -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                <h3 class="font-bold text-white mb-6"><i class="fas fa-chart-line mr-2 text-indigo-400"></i>Tren Produksi 7 Hari Terakhir</h3>
                <div class="h-80">
                    <canvas id="myChart"></canvas>
                </div>
            </div>

        </div>
    </main>
</div>

<script>
    const ctx = document.getElementById('myChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Unit Produksi',
                data: <?= json_encode($data_produksi) ?>,
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99,102,241,.15)',
                borderWidth: 3,
                pointBackgroundColor: '#6366f1',
                pointRadius: 5,
                pointHoverRadius: 7,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { labels: { color: '#94a3b8', font: { family: 'Space Mono' } } }
            },
            scales: {
                x: { ticks: { color: '#64748b' }, grid: { color: 'rgba(255,255,255,.05)' } },
                y: { ticks: { color: '#64748b' }, grid: { color: 'rgba(255,255,255,.05)' }, beginAtZero: true }
            }
        }
    });
</script>
</body>
</html>
