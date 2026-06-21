<?php
session_start();
include 'koneksi.php';

// Keamanan: hanya operator_produksi yang boleh akses
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['operator_produksi', 'admin'])) {
    header("Location: index.php");
    exit;
}

$username   = $_SESSION['username'];
$id_user    = $_SESSION['id_user'];
$role       = $_SESSION['role'];
$today      = date('Y-m-d');
$jam_skrng  = (int) date('H');

// Deteksi shift otomatis berdasarkan jam
if ($jam_skrng >= 6 && $jam_skrng < 14) {
    $shift = "Shift 1 (06.00 – 14.00)";
    $shift_color = "text-emerald-400";
    $shift_bg    = "bg-emerald-500/10 border-emerald-500/30";
} elseif ($jam_skrng >= 14 && $jam_skrng < 22) {
    $shift = "Shift 2 (14.00 – 22.00)";
    $shift_color = "text-amber-400";
    $shift_bg    = "bg-amber-500/10 border-amber-500/30";
} else {
    $shift = "Shift 3 (22.00 – 06.00)";
    $shift_color = "text-blue-400";
    $shift_bg    = "bg-blue-500/10 border-blue-500/30";
}

// ── 1. Target harian (ambil dari produk, SUM semua target) ──────────────────
$qTarget = mysqli_query($conn, "SELECT SUM($K_PTARGET) as total_target FROM $T_PRODUCT");
$dTarget  = mysqli_fetch_assoc($qTarget);
$totalTarget = $dTarget['total_target'] ?? 0;

// ── 2. Total hasil produksi HARI INI oleh operator ini (prepared statement) ──
$stmtHasil = mysqli_prepare($conn,
    "SELECT SUM(p.$K_LQTY) as total_hasil
     FROM $T_LOG p
     WHERE p.$K_LUSER = ?
       AND DATE(p.$K_LTGL) = ?"
);
mysqli_stmt_bind_param($stmtHasil, "is", $id_user, $today);
mysqli_stmt_execute($stmtHasil);
$qHasil      = mysqli_stmt_get_result($stmtHasil);
$dHasil      = mysqli_fetch_assoc($qHasil);
$totalHasil  = $dHasil['total_hasil'] ?? 0;

// ── 3. Sisa target ──────────────────────────────────────────────────────────
$sisaTarget  = max(0, $totalTarget - $totalHasil);
$pctCapai    = $totalTarget > 0 ? min(100, round(($totalHasil / $totalTarget) * 100)) : 0;

// ── 4. Log aktivitas HARI INI oleh operator ini (prepared statement) ────────
$stmtLog = mysqli_prepare($conn,
    "SELECT p.$K_LQTY as jumlah,
            p.$K_LTGL as tanggal,
            pr.$K_PNAME as nama_produk,
            p.$K_LSTATUS as status
     FROM $T_LOG p
     LEFT JOIN $T_PRODUCT pr ON p.$K_LPID = pr.$K_PID
     WHERE p.$K_LUSER = ?
       AND DATE(p.$K_LTGL) = ?
     ORDER BY p.$K_LTGL DESC
     LIMIT 20"
);
mysqli_stmt_bind_param($stmtLog, "is", $id_user, $today);
mysqli_stmt_execute($stmtLog);
$qLog = mysqli_stmt_get_result($stmtLog);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Operator – Ensys</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sora', sans-serif; }
        .mono { font-family: 'Space Mono', monospace; }

        /* Animasi progress bar */
        @keyframes fillBar {
            from { width: 0%; }
            to   { width: <?= $pctCapai ?>%; }
        }
        .progress-fill { animation: fillBar 1.2s cubic-bezier(.4,0,.2,1) forwards; }

        /* Pulse untuk angka sisa target jika masih jauh */
        @keyframes softPulse {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0.6; }
        }
        .pulse-warn { animation: softPulse 2s ease-in-out infinite; }

        /* Card hover effect */
        .stat-card {
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 32px rgba(0,0,0,.25);
        }

        /* Row hover tabel */
        .log-row:hover td { background: rgba(59,130,246,.06); }
    </style>
</head>
<body class="bg-slate-950 text-white min-h-screen">

<!-- ═══════════════════════════════════════════════════════ LAYOUT UTAMA -->
<div class="flex min-h-screen">

    <!-- ▌SIDEBAR ▌-->
    <aside class="w-64 bg-slate-900 border-r border-slate-800 flex flex-col justify-between shrink-0 min-h-screen">
        <div>
            <!-- Logo -->
            <div class="px-6 py-7 border-b border-slate-800">
                <h2 class="text-xl font-black tracking-widest text-blue-400 mono">ENSYS</h2>
                <p class="text-[10px] text-slate-500 mt-1 uppercase tracking-wider">Inventori Produksi</p>
            </div>

            <!-- Info Operator -->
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
                <!-- Shift Badge -->
                <div class="mt-3 flex items-center space-x-2 px-3 py-2 rounded-lg border <?= $shift_bg ?>">
                    <i class="fas fa-clock text-xs <?= $shift_color ?>"></i>
                    <span class="text-xs <?= $shift_color ?> font-semibold"><?= $shift ?></span>
                </div>
            </div>

            <!-- Navigasi -->
            <nav class="px-4 py-5 space-y-2">
                <p class="text-[9px] font-bold text-slate-600 uppercase tracking-widest px-2 mb-3">Menu Utama</p>

                <a href="dashboard_operator.php"
                   class="flex items-center space-x-3 px-4 py-3 bg-blue-600 text-white rounded-xl font-semibold text-sm transition">
                    <i class="fas fa-gauge-high w-5 text-center"></i>
                    <span>Dashboard Saya</span>
                </a>

                <!-- TOMBOL UTAMA: Input Produksi -->
                <a href="input_produksi.php"
                   class="flex items-center space-x-3 px-4 py-3.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold text-sm transition shadow-lg shadow-emerald-900/40">
                    <i class="fas fa-plus-circle w-5 text-center text-lg"></i>
                    <span>Input Produksi Baru</span>
                </a>

                <a href="log_aktivitas.php"
                   class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-list-check w-5 text-center text-indigo-400"></i>
                    <span>Log Aktivitas Saya</span>
                </a>

                <a href="index.php"
                   class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-400 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-home w-5 text-center text-slate-500"></i>
                    <span>Dashboard Utama</span>
                </a>
            </nav>
        </div>

        <!-- Logout -->
        <div class="px-4 py-5 border-t border-slate-800">
            <a href="logout.php"
               class="flex items-center space-x-3 px-4 py-3 text-red-400 hover:bg-red-500/10 rounded-xl text-sm transition">
                <i class="fas fa-sign-out-alt w-5 text-center"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- ▌KONTEN UTAMA ▌-->
    <main class="flex-1 p-8 overflow-y-auto">
        <div class="max-w-5xl mx-auto space-y-8">

            <!-- ── HEADER ── -->
            <div class="flex items-start justify-between">
                <div>
                    <h1 class="text-3xl font-extrabold text-white">
                        Halo, <?= htmlspecialchars($username) ?>!
                    </h1>
                    <p class="text-slate-400 mt-1 text-sm">
                        <i class="fas fa-calendar-day mr-1 text-blue-400"></i>
                        <?= date('l, d F Y') ?> &nbsp;·&nbsp;
                        <i class="fas fa-clock mr-1 text-blue-400"></i>
                        <span id="jam-live" class="mono font-bold text-blue-300"><?= date('H:i:s') ?></span>
                    </p>
                </div>
                <a href="input_produksi.php"
                   class="hidden md:flex items-center space-x-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-5 py-3 rounded-xl shadow-lg shadow-emerald-900/30 transition text-sm">
                    <i class="fas fa-plus text-base"></i>
                    <span>Input Produksi</span>
                </a>
            </div>

            <!-- ── 3 STAT CARDS ── -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

                <!-- Card 1: Target Harian -->
                <div class="stat-card bg-slate-900 border border-slate-800 rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Target Hari Ini</p>
                        <span class="w-9 h-9 bg-blue-500/15 rounded-xl flex items-center justify-center">
                            <i class="fas fa-bullseye text-blue-400 text-sm"></i>
                        </span>
                    </div>
                    <p class="text-5xl font-black mono text-white"><?= number_format($totalTarget, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-2">Unit / Pcs</p>
                    <div class="h-0.5 w-full bg-blue-500/30 rounded-full mt-5"></div>
                </div>

                <!-- Card 2: Hasil Produksi -->
                <div class="stat-card bg-slate-900 border border-slate-800 rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Sudah Diproduksi</p>
                        <span class="w-9 h-9 bg-emerald-500/15 rounded-xl flex items-center justify-center">
                            <i class="fas fa-check-circle text-emerald-400 text-sm"></i>
                        </span>
                    </div>
                    <p class="text-5xl font-black mono text-emerald-400"><?= number_format($totalHasil, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-2">Good Product hari ini</p>
                    <div class="h-0.5 w-full bg-emerald-500/30 rounded-full mt-5"></div>
                </div>

                <!-- Card 3: Sisa Target -->
                <div class="stat-card bg-slate-900 border border-<?= $sisaTarget > 0 ? 'amber' : 'emerald' ?>-500/30 rounded-2xl p-6
                    <?= $sisaTarget > 0 ? 'border-amber-500/20' : 'border-emerald-500/20 bg-emerald-950/30' ?>">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Sisa Target</p>
                        <span class="w-9 h-9 <?= $sisaTarget > 0 ? 'bg-amber-500/15' : 'bg-emerald-500/15' ?> rounded-xl flex items-center justify-center">
                            <i class="fas <?= $sisaTarget > 0 ? 'fa-hourglass-half text-amber-400' : 'fa-trophy text-emerald-400' ?> text-sm"></i>
                        </span>
                    </div>
                    <?php if ($sisaTarget > 0): ?>
                        <p class="text-5xl font-black mono text-amber-400 pulse-warn"><?= number_format($sisaTarget, 0, ',', '.') ?></p>
                        <p class="text-slate-500 text-xs mt-2">Unit lagi untuk capai target</p>
                    <?php else: ?>
                        <p class="text-5xl font-black mono text-emerald-400">DONE!</p>
                        <p class="text-emerald-400 text-xs mt-2 font-semibold">🎉 Target hari ini tercapai!</p>
                    <?php endif; ?>
                    <div class="h-0.5 w-full <?= $sisaTarget > 0 ? 'bg-amber-500/30' : 'bg-emerald-500/30' ?> rounded-full mt-5"></div>
                </div>
            </div>

            <!-- ── PROGRESS BAR ── -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-sm font-semibold text-slate-300">
                        <i class="fas fa-chart-line mr-2 text-blue-400"></i>Progress Pencapaian Target
                    </p>
                    <span class="mono font-black text-xl <?= $pctCapai >= 100 ? 'text-emerald-400' : ($pctCapai >= 60 ? 'text-amber-400' : 'text-red-400') ?>">
                        <?= $pctCapai ?>%
                    </span>
                </div>
                <div class="w-full bg-slate-800 rounded-full h-4 overflow-hidden">
                    <div class="progress-fill h-4 rounded-full
                        <?= $pctCapai >= 100 ? 'bg-emerald-500' : ($pctCapai >= 60 ? 'bg-amber-500' : 'bg-red-500') ?>
                        flex items-center justify-end pr-2 min-w-[2rem]">
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-2">
                    <?= number_format($totalHasil, 0, ',', '.') ?> dari <?= number_format($totalTarget, 0, ',', '.') ?> unit selesai diproduksi hari ini
                </p>
            </div>

            <!-- ── TABEL LOG AKTIVITAS HARI INI ── -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-white">
                            <i class="fas fa-list-check mr-2 text-indigo-400"></i>Log Produksi Hari Ini
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Riwayat input yang kamu catat hari ini</p>
                    </div>
                    <a href="input_produksi.php"
                       class="text-xs bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-4 py-2 rounded-lg transition">
                        + Tambah
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-800/60 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                <th class="px-6 py-4 text-left">Jam Input</th>
                                <th class="px-6 py-4 text-left">Nama Produk</th>
                                <th class="px-6 py-4 text-center">Jumlah (Pcs)</th>
                                <th class="px-6 py-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php if (mysqli_num_rows($qLog) > 0): ?>
                                <?php while ($log = mysqli_fetch_assoc($qLog)): ?>
                                    <?php
                                        $status = strtolower($log['status'] ?? 'selesai');
                                        $statusLabel = ucfirst($status ?: 'Selesai');
                                        $statusClass  = match(true) {
                                            str_contains($status, 'selesai') => 'bg-emerald-500/15 text-emerald-400',
                                            str_contains($status, 'proses')  => 'bg-blue-500/15 text-blue-400',
                                            str_contains($status, 'reject')  => 'bg-red-500/15 text-red-400',
                                            default => 'bg-slate-700 text-slate-300'
                                        };
                                    ?>
                                    <tr class="log-row transition">
                                        <td class="px-6 py-4 mono text-slate-400 text-xs">
                                            <?= date('H:i', strtotime($log['tanggal'])) ?>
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
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-16 text-center">
                                        <div class="flex flex-col items-center space-y-3">
                                            <div class="w-14 h-14 bg-slate-800 rounded-2xl flex items-center justify-center">
                                                <i class="fas fa-inbox text-slate-600 text-2xl"></i>
                                            </div>
                                            <p class="text-slate-500 font-medium">Belum ada log produksi hari ini</p>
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

<!-- Jam live update -->
<script>
    function updateJam() {
        const el = document.getElementById('jam-live');
        if (el) {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2,'0');
            const mm = String(now.getMinutes()).padStart(2,'0');
            const ss = String(now.getSeconds()).padStart(2,'0');
            el.textContent = `${hh}:${mm}:${ss}`;
        }
    }
    setInterval(updateJam, 1000);
</script>

</body>
</html>
