<?php
session_start();
include 'koneksi.php';

$allowed = ['qc', 'admin'];
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed)) {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['username'];
$role     = $_SESSION['role'];
$today    = date('Y-m-d');

$jam = (int) date('H');
if ($jam >= 6 && $jam < 14) {
    $shift = "Shift 1"; $shift_range = "06.00–14.00";
    $shift_color = "text-emerald-400"; $shift_bg = "bg-emerald-500/10 border-emerald-500/30";
} elseif ($jam >= 14 && $jam < 22) {
    $shift = "Shift 2"; $shift_range = "14.00–22.00";
    $shift_color = "text-amber-400"; $shift_bg = "bg-amber-500/10 border-amber-500/30";
} else {
    $shift = "Shift 3"; $shift_range = "22.00–06.00";
    $shift_color = "text-blue-400"; $shift_bg = "bg-blue-500/10 border-blue-500/30";
}

$stmtGood = mysqli_prepare($conn, "SELECT SUM($K_LQTY) as total FROM $T_LOG WHERE DATE($K_LTGL) = ?");
mysqli_stmt_bind_param($stmtGood, "s", $today);
mysqli_stmt_execute($stmtGood);
$qGood = mysqli_stmt_get_result($stmtGood);
$dGood = mysqli_fetch_assoc($qGood);
$totalGood = $dGood['total'] ?? 0;

$stmtReject = mysqli_prepare($conn, "SELECT SUM($K_REJQTY) as total FROM $T_REJECT WHERE $K_REJTGL = ?");
mysqli_stmt_bind_param($stmtReject, "s", $today);
mysqli_stmt_execute($stmtReject);
$qReject = mysqli_stmt_get_result($stmtReject);
if (!$qReject) { $totalReject = 0; } else { $dReject = mysqli_fetch_assoc($qReject); $totalReject = $dReject['total'] ?? 0; }

$totalDiperiksa = $totalGood + $totalReject;
$yieldRate = $totalDiperiksa > 0 ? round(($totalGood / $totalDiperiksa) * 100, 1) : 100;
$yieldAlert = $yieldRate < 98;

// Ambil jenis cacat untuk dropdown modal edit
$jenisOptions = ['Kerusakan Fisik', 'Salah Ukuran', 'Cacat Permukaan', 'Salah Warna', 'Tidak Berfungsi'];

$stmtLog = mysqli_prepare($conn,
    "SELECT r.$K_REJID as id_reject,
            r.$K_REJQTY as jumlah, r.$K_REJJENIS as jenis, r.$K_REJKET as ket,
            r.$K_REJTGL as tanggal,
            pr.$K_PNAME as nama_produk,
            s.$K_SNAME as nama_stasiun
     FROM $T_REJECT r
     LEFT JOIN $T_LOG p      ON r.$K_REJLPID    = p.$K_LID
     LEFT JOIN $T_PRODUCT pr ON p.$K_LPID        = pr.$K_PID
     LEFT JOIN $T_STASIUN s  ON r.$K_REJSTASID   = s.$K_SID
     WHERE r.$K_REJTGL = ?
     ORDER BY r.$K_REJID DESC LIMIT 30"
);
mysqli_stmt_bind_param($stmtLog, "s", $today);
mysqli_stmt_execute($stmtLog);
$qLog = mysqli_stmt_get_result($stmtLog);

$stmtBreakdown = mysqli_prepare($conn,
    "SELECT $K_REJJENIS as jenis, SUM($K_REJQTY) as total
     FROM $T_REJECT WHERE $K_REJTGL = ?
     GROUP BY $K_REJJENIS ORDER BY total DESC"
);
mysqli_stmt_bind_param($stmtBreakdown, "s", $today);
mysqli_stmt_execute($stmtBreakdown);
$qBreakdown = mysqli_stmt_get_result($stmtBreakdown);

$colorMap = [
    'Kerusakan Fisik' => ['bar'=>'bg-red-500',    'badge'=>'bg-red-500/15 text-red-400'],
    'Salah Ukuran'    => ['bar'=>'bg-amber-500',  'badge'=>'bg-amber-500/15 text-amber-400'],
    'Cacat Permukaan' => ['bar'=>'bg-orange-500', 'badge'=>'bg-orange-500/15 text-orange-400'],
    'Salah Warna'     => ['bar'=>'bg-purple-500', 'badge'=>'bg-purple-500/15 text-purple-400'],
    'Tidak Berfungsi' => ['bar'=>'bg-blue-500',   'badge'=>'bg-blue-500/15 text-blue-400'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard QC – Ensys</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sora', sans-serif; }
        .mono { font-family: 'Space Mono', monospace; }
        .row-hover:hover td { background: rgba(239,68,68,.05); }
        @keyframes fillBar { from{width:0%} to{width:<?= $yieldRate ?>%} }
        .yield-fill { animation: fillBar 1.4s cubic-bezier(.4,0,.2,1) forwards; }
        @keyframes pulse-red { 0%,100%{box-shadow:0 0 0 0 rgba(239,68,68,.4)} 50%{box-shadow:0 0 0 8px rgba(239,68,68,0)} }
        .alert-pulse { animation: pulse-red 2s ease-in-out infinite; }
        /* Modal */
        #modalEdit, #modalHapus { transition: opacity .2s ease; }
    </style>
</head>
<body class="bg-slate-950 text-white min-h-screen">
<div class="flex min-h-screen">

    <aside class="w-64 bg-slate-900 border-r border-slate-800 flex flex-col justify-between shrink-0 min-h-screen">
        <div>
            <div class="px-6 py-7 border-b border-slate-800">
                <h2 class="text-xl font-black tracking-widest text-blue-400 mono">ENSYS</h2>
                <p class="text-[10px] text-slate-500 mt-1 uppercase tracking-wider">Quality Control</p>
            </div>
            <div class="px-5 py-4 border-b border-slate-800 bg-slate-800/40">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 rounded-full bg-red-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <?= strtoupper(substr($username, 0, 1)) ?>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate"><?= htmlspecialchars($username) ?></p>
                        <span class="text-[10px] font-mono bg-red-500/20 text-red-300 px-1.5 py-0.5 rounded uppercase"><?= htmlspecialchars($role) ?></span>
                    </div>
                </div>
                <div class="mt-3 flex items-center space-x-2 px-3 py-2 rounded-lg border <?= $shift_bg ?>">
                    <i class="fas fa-clock text-xs <?= $shift_color ?>"></i>
                    <span class="text-xs <?= $shift_color ?> font-semibold"><?= $shift ?> (<?= $shift_range ?>)</span>
                </div>
            </div>
            <nav class="px-4 py-5 space-y-2">
                <a href="dashboard_qc.php" class="flex items-center space-x-3 px-4 py-3 bg-red-600 text-white rounded-xl font-semibold text-sm transition">
                    <i class="fas fa-shield-halved w-5 text-center"></i><span>Dashboard QC</span>
                </a>
                <a href="reject.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-ban w-5 text-center text-red-400"></i><span>Input Reject</span>
                </a>
                <a href="index.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-400 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-home w-5 text-center text-slate-500"></i><span>Dashboard Utama</span>
                </a>
            </nav>
        </div>
        <div class="px-4 py-5 border-t border-slate-800">
            <a href="logout.php" class="flex items-center space-x-3 px-4 py-3 text-red-400 hover:bg-red-500/10 rounded-xl text-sm transition">
                <i class="fas fa-sign-out-alt w-5 text-center"></i><span>Logout</span>
            </a>
        </div>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto">
        <div class="max-w-6xl mx-auto space-y-7">

            <div class="flex items-start justify-between">
                <div>
                    <h1 class="text-3xl font-extrabold text-white">Dashboard Quality Control</h1>
                    <p class="text-slate-400 mt-1 text-sm">
                        <i class="fas fa-calendar-day mr-1 text-red-400"></i>
                        <?= date('l, d F Y') ?> &nbsp;·&nbsp;
                        <i class="fas fa-clock mr-1 text-red-400"></i>
                        <span id="jam-live" class="mono text-red-400 font-bold"><?= date('H:i:s') ?></span>
                    </p>
                </div>
                <a href="reject.php" class="flex items-center space-x-2 bg-red-600 hover:bg-red-500 text-white font-bold px-5 py-3 rounded-xl transition text-sm">
                    <i class="fas fa-plus"></i><span>Input Reject</span>
                </a>
            </div>

            <!-- STAT CARDS -->
            <div class="grid grid-cols-3 gap-5">
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 hover:-translate-y-1 transition duration-200">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Total Diperiksa</p>
                        <span class="w-9 h-9 bg-blue-500/15 rounded-xl flex items-center justify-center">
                            <i class="fas fa-magnifying-glass text-blue-400 text-sm"></i>
                        </span>
                    </div>
                    <p class="text-5xl font-black mono text-white"><?= number_format($totalDiperiksa, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-2">Unit diperiksa hari ini</p>
                    <div class="h-0.5 bg-blue-500/30 rounded-full mt-5"></div>
                </div>

                <div class="bg-slate-900 border <?= $totalReject > 0 ? 'border-red-500/30' : 'border-slate-800' ?> rounded-2xl p-6 hover:-translate-y-1 transition duration-200">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Total Reject</p>
                        <span class="w-9 h-9 <?= $totalReject > 0 ? 'bg-red-500/15' : 'bg-slate-700' ?> rounded-xl flex items-center justify-center">
                            <i class="fas fa-ban <?= $totalReject > 0 ? 'text-red-400' : 'text-slate-500' ?> text-sm"></i>
                        </span>
                    </div>
                    <p class="text-5xl font-black mono <?= $totalReject > 0 ? 'text-red-400' : 'text-slate-500' ?>"><?= number_format($totalReject, 0, ',', '.') ?></p>
                    <p class="text-slate-500 text-xs mt-2">Unit produk cacat hari ini</p>
                    <div class="h-0.5 <?= $totalReject > 0 ? 'bg-red-500/30' : 'bg-slate-700' ?> rounded-full mt-5"></div>
                </div>

                <div class="rounded-2xl p-6 hover:-translate-y-1 transition duration-200 <?= $yieldAlert ? 'bg-red-950/40 border border-red-500/40 alert-pulse' : 'bg-slate-900 border border-emerald-500/20' ?>">
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Yield Rate</p>
                        <span class="w-9 h-9 <?= $yieldAlert ? 'bg-red-500/20' : 'bg-emerald-500/15' ?> rounded-xl flex items-center justify-center">
                            <i class="fas <?= $yieldAlert ? 'fa-triangle-exclamation text-red-400' : 'fa-chart-pie text-emerald-400' ?> text-sm"></i>
                        </span>
                    </div>
                    <p class="text-5xl font-black mono <?= $yieldAlert ? 'text-red-400' : 'text-emerald-400' ?>"><?= $yieldRate ?>%</p>
                    <?php if ($yieldAlert): ?>
                        <p class="text-red-400 text-xs mt-2 font-bold">⚠ Di bawah standar 98%!</p>
                    <?php else: ?>
                        <p class="text-slate-500 text-xs mt-2">Tingkat kelolosan mutu</p>
                    <?php endif; ?>
                    <div class="h-0.5 <?= $yieldAlert ? 'bg-red-500/30' : 'bg-emerald-500/30' ?> rounded-full mt-5"></div>
                </div>
            </div>

            <!-- YIELD PROGRESS BAR -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-sm font-semibold text-slate-300">
                        <i class="fas fa-chart-line mr-2 <?= $yieldAlert ? 'text-red-400' : 'text-emerald-400' ?>"></i>
                        Yield Rate Hari Ini
                    </p>
                    <div class="flex items-center space-x-3">
                        <span class="text-xs text-slate-500">Standar minimum: <strong class="text-slate-300">98%</strong></span>
                        <span class="mono font-black text-xl <?= $yieldAlert ? 'text-red-400' : 'text-emerald-400' ?>"><?= $yieldRate ?>%</span>
                    </div>
                </div>
                <div class="relative w-full bg-slate-800 rounded-full h-5 overflow-hidden">
                    <div class="absolute top-0 bottom-0 w-0.5 bg-amber-400 z-10" style="left:98%"></div>
                    <div class="yield-fill h-5 rounded-full <?= $yieldAlert ? 'bg-red-500' : 'bg-emerald-500' ?>"></div>
                </div>
                <div class="flex justify-between mt-1.5 text-[10px] text-slate-600">
                    <span>0%</span><span class="text-amber-400">▲ Batas 98%</span><span>100%</span>
                </div>
                <p class="text-xs text-slate-500 mt-2">
                    <?= number_format($totalGood, 0, ',', '.') ?> produk bagus dari <?= number_format($totalDiperiksa, 0, ',', '.') ?> total diperiksa
                </p>
            </div>

            <!-- BREAKDOWN CACAT -->
            <?php if ($qBreakdown && mysqli_num_rows($qBreakdown) > 0): ?>
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                <h3 class="font-bold text-white mb-5"><i class="fas fa-chart-bar mr-2 text-amber-400"></i>Breakdown Jenis Cacat Hari Ini</h3>
                <div class="space-y-3">
                    <?php while ($b = mysqli_fetch_assoc($qBreakdown)):
                        $pct = $totalReject > 0 ? round(($b['total'] / $totalReject) * 100) : 0;
                        $c   = $colorMap[$b['jenis']] ?? ['bar'=>'bg-slate-500','badge'=>'bg-slate-700 text-slate-300'];
                    ?>
                    <div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="font-semibold text-slate-300"><?= htmlspecialchars($b['jenis']) ?></span>
                            <span class="mono text-slate-400"><?= $b['total'] ?> unit (<?= $pct ?>%)</span>
                        </div>
                        <div class="w-full bg-slate-800 rounded-full h-2">
                            <div class="<?= $c['bar'] ?> h-2 rounded-full" style="width:<?= $pct ?>%"></div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- TABEL LOG -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-white"><i class="fas fa-list-check mr-2 text-red-400"></i>Log Reject Hari Ini</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Riwayat produk reject yang dicatat tim QC hari ini</p>
                    </div>
                    <a href="reject.php" class="text-xs bg-red-600 hover:bg-red-500 text-white font-bold px-4 py-2 rounded-lg transition">+ Input Reject</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-800/60 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                <th class="px-6 py-4 text-left">Shift</th>
                                <th class="px-6 py-4 text-left">Nama Produk</th>
                                <th class="px-6 py-4 text-center">Jumlah</th>
                                <th class="px-6 py-4 text-left">Jenis Cacat</th>
                                <th class="px-6 py-4 text-left">Stasiun Kerja</th>
                                <th class="px-6 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php if ($qLog && mysqli_num_rows($qLog) > 0):
                                while ($log = mysqli_fetch_assoc($qLog)):
                                    $jenis = $log['jenis'] ?? '-';
                                    $badge = $colorMap[$jenis]['badge'] ?? 'bg-slate-700 text-slate-300';
                            ?>
                            <tr class="row-hover transition">
                                <td class="px-6 py-4"><span class="text-xs mono font-bold <?= $shift_color ?>"><?= $shift ?></span></td>
                                <td class="px-6 py-4 font-semibold text-white"><?= htmlspecialchars($log['nama_produk'] ?? '–') ?></td>
                                <td class="px-6 py-4 text-center"><span class="mono font-black text-red-400 text-base"><?= $log['jumlah'] ?></span></td>
                                <td class="px-6 py-4"><span class="text-xs font-bold px-3 py-1 rounded-full <?= $badge ?>"><?= htmlspecialchars($jenis) ?></span></td>
                                <td class="px-6 py-4 text-slate-400 text-sm"><?= htmlspecialchars($log['nama_stasiun'] ?? '–') ?></td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center space-x-2">
                                        <!-- Tombol Edit -->
                                        <button onclick='bukaEdit(<?= json_encode([
                                            "id"     => $log["id_reject"],
                                            "jumlah" => $log["jumlah"],
                                            "jenis"  => $log["jenis"],
                                            "ket"    => $log["ket"],
                                        ]) ?>)'
                                            class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-500/15 hover:bg-blue-500/30 text-blue-400 hover:text-blue-300 transition"
                                            title="Edit">
                                            <i class="fas fa-pen text-xs"></i>
                                        </button>
                                        <!-- Tombol Hapus -->
                                        <button onclick="bukaHapus(<?= $log['id_reject'] ?>, '<?= htmlspecialchars(addslashes($log['nama_produk'] ?? '–')) ?>')"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-500/15 hover:bg-red-500/30 text-red-400 hover:text-red-300 transition"
                                            title="Hapus">
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center space-y-3">
                                        <div class="w-14 h-14 bg-slate-800 rounded-2xl flex items-center justify-center">
                                            <i class="fas fa-check-double text-emerald-500 text-2xl"></i>
                                        </div>
                                        <p class="text-slate-500 font-medium">Belum ada reject hari ini</p>
                                        <p class="text-xs text-slate-600">Semua produk lolos QC 🎉</p>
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

<!-- ═══════════════════════════════════════════
     MODAL EDIT
     ═══════════════════════════════════════════ -->
<div id="modalEdit" class="fixed inset-0 bg-black/70 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-700 rounded-2xl w-full max-w-md shadow-2xl">
        <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
            <h3 class="font-bold text-white"><i class="fas fa-pen mr-2 text-blue-400"></i>Edit Data Reject</h3>
            <button onclick="tutupModal('modalEdit')" class="text-slate-500 hover:text-white transition">
                <i class="fas fa-xmark text-lg"></i>
            </button>
        </div>
        <form method="POST" action="proses_edit_reject.php">
            <input type="hidden" name="id_reject" id="edit_id">
            <div class="px-6 py-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Jumlah Reject</label>
                    <input type="number" name="jumlah" id="edit_jumlah" min="1"
                           class="w-full bg-slate-800 border border-slate-700 text-white text-sm px-4 py-3 rounded-xl mono focus:outline-none focus:border-blue-500 transition"
                           required>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Jenis Cacat</label>
                    <select name="jenis" id="edit_jenis"
                            class="w-full bg-slate-800 border border-slate-700 text-white text-sm px-4 py-3 rounded-xl focus:outline-none focus:border-blue-500 transition">
                        <?php foreach ($jenisOptions as $j): ?>
                        <option value="<?= $j ?>"><?= $j ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Keterangan</label>
                    <textarea name="keterangan" id="edit_ket" rows="3"
                              class="w-full bg-slate-800 border border-slate-700 text-white text-sm px-4 py-3 rounded-xl focus:outline-none focus:border-blue-500 transition resize-none"
                              placeholder="Keterangan tambahan..."></textarea>
                </div>
            </div>
            <div class="px-6 py-4 border-t border-slate-800 flex justify-end space-x-3">
                <button type="button" onclick="tutupModal('modalEdit')"
                        class="px-5 py-2.5 text-sm text-slate-400 hover:text-white hover:bg-slate-800 rounded-xl transition font-semibold">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 text-sm bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl transition">
                    <i class="fas fa-save mr-1.5"></i>Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ═══════════════════════════════════════════
     MODAL HAPUS
     ═══════════════════════════════════════════ -->
<div id="modalHapus" class="fixed inset-0 bg-black/70 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-red-500/30 rounded-2xl w-full max-w-sm shadow-2xl">
        <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
            <h3 class="font-bold text-white"><i class="fas fa-trash mr-2 text-red-400"></i>Hapus Data Reject</h3>
            <button onclick="tutupModal('modalHapus')" class="text-slate-500 hover:text-white transition">
                <i class="fas fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="px-6 py-6 text-center space-y-3">
            <div class="w-14 h-14 bg-red-500/15 rounded-2xl flex items-center justify-center mx-auto">
                <i class="fas fa-triangle-exclamation text-red-400 text-2xl"></i>
            </div>
            <p class="text-white font-semibold">Yakin ingin menghapus?</p>
            <p class="text-slate-400 text-sm">Data reject produk <strong id="hapus_nama" class="text-white"></strong> akan dihapus permanen.</p>
        </div>
        <form method="POST" action="proses_hapus_reject.php">
            <input type="hidden" name="id_reject" id="hapus_id">
            <div class="px-6 py-4 border-t border-slate-800 flex justify-end space-x-3">
                <button type="button" onclick="tutupModal('modalHapus')"
                        class="px-5 py-2.5 text-sm text-slate-400 hover:text-white hover:bg-slate-800 rounded-xl transition font-semibold">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 text-sm bg-red-600 hover:bg-red-500 text-white font-bold rounded-xl transition">
                    <i class="fas fa-trash mr-1.5"></i>Hapus
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Jam live
    setInterval(function(){
        var el = document.getElementById('jam-live');
        if(el){ var n=new Date(); el.textContent=[n.getHours(),n.getMinutes(),n.getSeconds()].map(function(x){return String(x).padStart(2,'0')}).join(':'); }
    }, 1000);

    // Buka modal edit
    function bukaEdit(data) {
        document.getElementById('edit_id').value    = data.id;
        document.getElementById('edit_jumlah').value = data.jumlah;
        document.getElementById('edit_ket').value   = data.ket ?? '';
        var sel = document.getElementById('edit_jenis');
        for (var i = 0; i < sel.options.length; i++) {
            sel.options[i].selected = (sel.options[i].value === data.jenis);
        }
        document.getElementById('modalEdit').classList.remove('hidden');
    }

    // Buka modal hapus
    function bukaHapus(id, nama) {
        document.getElementById('hapus_id').value = id;
        document.getElementById('hapus_nama').textContent = nama;
        document.getElementById('modalHapus').classList.remove('hidden');
    }

    // Tutup modal
    function tutupModal(id) {
        document.getElementById(id).classList.add('hidden');
    }

    // Klik backdrop untuk tutup modal
    ['modalEdit','modalHapus'].forEach(function(id) {
        document.getElementById(id).addEventListener('click', function(e) {
            if (e.target === this) tutupModal(id);
        });
    });
</script>
</body>
</html>
