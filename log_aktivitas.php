<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['operator_produksi', 'admin'])) {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['username'];
$id_user  = $_SESSION['id_user'];
$role     = $_SESSION['role'];

// ──────────────────────────────────────────────────────
// PERBAIKAN 1: Sanitasi $filter_tgl sebelum masuk query
// ──────────────────────────────────────────────────────
$filter_tgl_raw = $_GET['tanggal'] ?? date('Y-m-d');

// Validasi format Y-m-d; fallback ke hari ini jika tidak valid
$filter_tgl = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_tgl_raw))
    ? $filter_tgl_raw
    : date('Y-m-d');

// ──────────────────────────────────────────────────────
// Query log produksi — prepared statement (aman dari SQL Injection)
// gunakan DATE() agar kolom DATETIME tetap bisa difilter
// hanya berdasarkan tanggal saja
// ──────────────────────────────────────────────────────
$sqlLog = "SELECT p.$K_LQTY   AS jumlah,
                  p.$K_LTGL   AS tanggal,
                  pr.$K_PNAME AS nama_produk,
                  p.$K_LSTATUS AS status,
                  p.$K_LID    AS id_produksi
           FROM $T_LOG p
           LEFT JOIN $T_PRODUCT pr ON p.$K_LPID = pr.$K_PID
           WHERE p.$K_LUSER = ?
             AND DATE(p.$K_LTGL) = ?
           ORDER BY p.$K_LTGL DESC";

$stmtLog = mysqli_prepare($conn, $sqlLog);
mysqli_stmt_bind_param($stmtLog, "is", $id_user, $filter_tgl);
mysqli_stmt_execute($stmtLog);
$qLog   = mysqli_stmt_get_result($stmtLog);
$errLog = mysqli_error($conn); // tangkap error MySQL jika ada

// Total produksi pada tanggal yang difilter - prepared statement
$sqlTotal = "SELECT SUM($K_LQTY) AS total
             FROM $T_LOG
             WHERE $K_LUSER = ?
               AND DATE($K_LTGL) = ?";

$stmtTotal = mysqli_prepare($conn, $sqlTotal);
mysqli_stmt_bind_param($stmtTotal, "is", $id_user, $filter_tgl);
mysqli_stmt_execute($stmtTotal);
$qTotal       = mysqli_stmt_get_result($stmtTotal);
$dTotal       = mysqli_fetch_assoc($qTotal);
$totalHariIni = $dTotal['total'] ?? 0;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas – Ensys</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sora', sans-serif; }
        .mono { font-family: 'Space Mono', monospace; }
        .log-row:hover td { background: rgba(59,130,246,.06); }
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
                        <span class="text-[10px] font-mono bg-blue-500/20 text-blue-300 px-1.5 py-0.5 rounded uppercase">
                            <?= htmlspecialchars($role) ?>
                        </span>
                    </div>
                </div>
            </div>

            <nav class="px-4 py-5 space-y-2">
                <a href="dashboard_operator.php"
                   class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-gauge-high w-5 text-center text-blue-400"></i>
                    <span>Dashboard Saya</span>
                </a>
                <a href="input_produksi.php"
                   class="flex items-center space-x-3 px-4 py-3.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold text-sm transition">
                    <i class="fas fa-plus-circle w-5 text-center text-lg"></i>
                    <span>Input Produksi Baru</span>
                </a>
                <a href="log_aktivitas.php"
                   class="flex items-center space-x-3 px-4 py-3 bg-indigo-600 text-white rounded-xl font-semibold text-sm transition">
                    <i class="fas fa-list-check w-5 text-center"></i>
                    <span>Log Aktivitas Saya</span>
                </a>
                <a href="index.php"
                   class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-400 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-home w-5 text-center text-slate-500"></i>
                    <span>Dashboard Utama</span>
                </a>
            </nav>
        </div>

        <div class="px-4 py-5 border-t border-slate-800">
            <a href="logout.php"
               class="flex items-center space-x-3 px-4 py-3 text-red-400 hover:bg-red-500/10 rounded-xl text-sm transition">
                <i class="fas fa-sign-out-alt w-5 text-center"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- KONTEN -->
    <main class="flex-1 p-8 overflow-y-auto">
        <div class="max-w-4xl mx-auto space-y-6">

            <!-- HEADER -->
            <div class="flex items-start justify-between">
                <div>
                    <h1 class="text-3xl font-extrabold text-white">Log Aktivitas</h1>
                    <p class="text-slate-400 mt-1 text-sm">Riwayat produksi yang kamu catat</p>
                </div>
                <a href="input_produksi.php"
                   class="flex items-center space-x-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-5 py-3 rounded-xl transition text-sm">
                    <i class="fas fa-plus"></i>
                    <span>Input Produksi</span>
                </a>
            </div>


            <!-- FILTER TANGGAL -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 flex flex-wrap items-center gap-4">
                <i class="fas fa-calendar-day text-blue-400"></i>
                <p class="text-sm text-slate-300 font-semibold">Filter Tanggal:</p>
                <form method="GET" class="flex items-center space-x-3">
                    <input type="date" name="tanggal" value="<?= htmlspecialchars($filter_tgl) ?>"
                           class="bg-slate-800 border border-slate-700 text-white text-sm px-4 py-2 rounded-lg mono focus:outline-none focus:border-blue-500">
                    <button type="submit"
                            class="bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold px-4 py-2 rounded-lg transition">
                        Tampilkan
                    </button>
                    <a href="log_aktivitas.php"
                       class="text-slate-400 hover:text-white text-sm px-3 py-2 rounded-lg hover:bg-slate-800 transition">
                        Hari Ini
                    </a>

                </form>
            </div>

            <!-- STAT TOTAL -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1">
                        Total Produksi — <?= date('d F Y', strtotime($filter_tgl)) ?>
                    </p>
                    <p class="text-4xl font-black mono text-emerald-400">
                        <?= number_format($totalHariIni, 0, ',', '.') ?>
                        <span class="text-lg text-slate-400 font-normal">Pcs</span>
                    </p>
                </div>
                <div class="w-14 h-14 bg-emerald-500/10 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-box-open text-emerald-400 text-xl"></i>
                </div>
            </div>

            <!-- TABEL LOG -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-800">
                    <h3 class="font-bold text-white">
                        <i class="fas fa-list-check mr-2 text-indigo-400"></i>
                        Detail Log Produksi
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-800/60 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                <th class="px-6 py-4 text-left">No</th>
                                <th class="px-6 py-4 text-left">Jam Input</th>
                                <th class="px-6 py-4 text-left">Nama Produk</th>
                                <th class="px-6 py-4 text-center">Jumlah (Pcs)</th>
                                <th class="px-6 py-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php if ($qLog && mysqli_num_rows($qLog) > 0):
                                $no = 1;
                                while ($log = mysqli_fetch_assoc($qLog)):
                                    $status      = strtolower($log['status'] ?? 'selesai');
                                    $statusLabel = ucfirst($status ?: 'Selesai');
                                    $statusClass = match(true) {
                                        str_contains($status, 'selesai') => 'bg-emerald-500/15 text-emerald-400',
                                        str_contains($status, 'proses')  => 'bg-blue-500/15 text-blue-400',
                                        str_contains($status, 'reject')  => 'bg-red-500/15 text-red-400',
                                        default                          => 'bg-slate-700 text-slate-300'
                                    };
                            ?>
                                <tr class="log-row transition">
                                    <td class="px-6 py-4 text-slate-500 mono text-xs"><?= $no++ ?></td>
                                    <td class="px-6 py-4 mono text-slate-400 text-xs">
                                        <?= date('H:i:s', strtotime($log['tanggal'])) ?>
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-white">
                                        <?= htmlspecialchars($log['nama_produk'] ?? '-') ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="mono font-black text-emerald-400 text-base">
                                            <?= number_format($log['jumlah'], 0, ',', '.') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="text-xs font-bold px-3 py-1 rounded-full <?= $statusClass ?>">
                                            <?= htmlspecialchars($statusLabel) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-16 text-center">
                                        <div class="flex flex-col items-center space-y-3">
                                            <div class="w-14 h-14 bg-slate-800 rounded-2xl flex items-center justify-center">
                                                <i class="fas fa-inbox text-slate-600 text-2xl"></i>
                                            </div>
                                            <p class="text-slate-500 font-medium">Tidak ada log untuk tanggal ini</p>
                                            <?php if ($errLog): ?>
                                            <p class="text-red-400 text-xs mono">DB Error: <?= htmlspecialchars($errLog) ?></p>
                                            <?php endif; ?>
                                            <a href="input_produksi.php"
                                               class="text-xs bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-5 py-2 rounded-lg transition">
                                                Mulai Input Sekarang
                                            </a>
                                        </div>
                                    </td>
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
