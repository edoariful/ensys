<?php
session_start();
include 'koneksi.php';

$allowed = ['admin', 'qc'];
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed)) {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['username'];
$role     = $_SESSION['role'];
$today    = date('Y-m-d');
$pesan    = $_GET['pesan'] ?? '';

// Ambil data produk untuk dropdown
$qProduk = mysqli_query($conn, "SELECT $K_PID as id, $K_PNAME as nama FROM $T_PRODUCT ORDER BY $K_PNAME ASC");
if (!$qProduk) $qProduk = false;

// Ambil data stasiun kerja untuk dropdown
$qStasiun = mysqli_query($conn, "SELECT $K_SID as id, $K_SNAME as nama FROM $T_STASIUN ORDER BY $K_SNAME ASC");
if (!$qStasiun) $qStasiun = false;

// Ambil log produksi untuk dropdown id_produksi
$qProduksi = mysqli_query($conn,
    "SELECT p.$K_LID as id_produksi, pr.$K_PNAME as nama_produk, p.$K_LTGL as tanggal
     FROM $T_LOG p
     LEFT JOIN $T_PRODUCT pr ON p.$K_LPID = pr.$K_PID
     ORDER BY p.$K_LID DESC LIMIT 50"
);
if (!$qProduksi) $qProduksi = false;

// Proses form submit - prepared statement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jumlah_reject = (int) ($_POST['jumlah_reject'] ?? 0);
    $jenis_reject  = $_POST['jenis_reject'] ?? '';
    $keterangan    = $_POST['keterangan'] ?? '';
    $id_produksi   = (int) ($_POST['id_produksi'] ?? 0);
    $id_stasiun    = (int) ($_POST['id_stasiun'] ?? 0);

    $stmtInsert = mysqli_prepare($conn,
        "INSERT INTO $T_REJECT ($K_REJQTY, $K_REJJENIS, $K_REJKET, $K_REJTGL, $K_REJLPID, $K_REJSTASID)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmtInsert, "isssii", $jumlah_reject, $jenis_reject, $keterangan, $today, $id_produksi, $id_stasiun);

    if (mysqli_stmt_execute($stmtInsert)) {
        // Kurangi stok produk berdasarkan id_produksi yang dipilih
        $stmtCari = mysqli_prepare($conn, "SELECT $K_LPID as id_produk FROM $T_LOG WHERE $K_LID = ?");
        mysqli_stmt_bind_param($stmtCari, "i", $id_produksi);
        mysqli_stmt_execute($stmtCari);
        $qCariProduk = mysqli_stmt_get_result($stmtCari);
        $dataProduk = mysqli_fetch_assoc($qCariProduk);

        if ($dataProduk) {
            $id_produk = $dataProduk['id_produk'];
            $stmtUpdStok = mysqli_prepare($conn,
                "UPDATE $T_PRODUCT SET $K_PSTOK = $K_PSTOK - ?
                 WHERE $K_PID = ? AND $K_PSTOK >= ?"
            );
            mysqli_stmt_bind_param($stmtUpdStok, "iii", $jumlah_reject, $id_produk, $jumlah_reject);
            mysqli_stmt_execute($stmtUpdStok);
            mysqli_stmt_close($stmtUpdStok);
        }
        mysqli_stmt_close($stmtCari);

        header("Location: reject.php?pesan=berhasil");
        exit;
    } else {
        $error = mysqli_stmt_error($stmtInsert);
    }
    mysqli_stmt_close($stmtInsert);
}

// Total reject hari ini - prepared statement
$stmtTotal = mysqli_prepare($conn, "SELECT SUM($K_REJQTY) as total FROM $T_REJECT WHERE $K_REJTGL = ?");
mysqli_stmt_bind_param($stmtTotal, "s", $today);
mysqli_stmt_execute($stmtTotal);
$qTotal = mysqli_stmt_get_result($stmtTotal);
$dTotal = $qTotal ? mysqli_fetch_assoc($qTotal) : ['total' => 0];
$totalReject = $dTotal['total'] ?? 0;

// Log reject hari ini - prepared statement
$stmtLog = mysqli_prepare($conn,
    "SELECT r.$K_REJQTY as jumlah, r.$K_REJJENIS as jenis, r.$K_REJKET as ket,
            pr.$K_PNAME as nama_produk, s.$K_SNAME as nama_stasiun
     FROM $T_REJECT r
     LEFT JOIN $T_LOG p      ON r.$K_REJLPID    = p.$K_LID
     LEFT JOIN $T_PRODUCT pr ON p.$K_LPID        = pr.$K_PID
     LEFT JOIN $T_STASIUN s  ON r.$K_REJSTASID   = s.$K_SID
     WHERE r.$K_REJTGL = ?
     ORDER BY r.$K_REJID DESC"
);
mysqli_stmt_bind_param($stmtLog, "s", $today);
mysqli_stmt_execute($stmtLog);
$qLog = mysqli_stmt_get_result($stmtLog);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Reject – Ensys</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Sora:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sora', sans-serif; }
        .mono { font-family: 'Space Mono', monospace; }
        .row-hover:hover td { background: rgba(239,68,68,.05); }
        select, input, textarea {
            color-scheme: dark;
        }
    </style>
</head>
<body class="bg-slate-950 text-white min-h-screen">
<div class="flex min-h-screen">

    <!-- SIDEBAR -->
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
            </div>
            <nav class="px-4 py-5 space-y-2">
                <a href="dashboard_qc.php" class="flex items-center space-x-3 px-4 py-3 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl text-sm transition">
                    <i class="fas fa-shield-halved w-5 text-center text-red-400"></i><span>Dashboard QC</span>
                </a>
                <a href="reject.php" class="flex items-center space-x-3 px-4 py-3 bg-red-600 text-white rounded-xl font-semibold text-sm transition">
                    <i class="fas fa-ban w-5 text-center"></i><span>Input Reject</span>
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

    <!-- KONTEN -->
    <main class="flex-1 p-8 overflow-y-auto">
        <div class="max-w-5xl mx-auto space-y-6">

            <!-- HEADER -->
            <div class="flex items-start justify-between">
                <div>
                    <h1 class="text-3xl font-extrabold text-white">Input Produk Reject</h1>
                    <p class="text-slate-400 mt-1 text-sm">
                        <i class="fas fa-calendar-day mr-1 text-red-400"></i><?= date('l, d F Y') ?>
                    </p>
                </div>
                <a href="dashboard_qc.php" class="flex items-center space-x-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold px-4 py-2.5 rounded-xl transition text-sm">
                    <i class="fas fa-arrow-left text-xs"></i><span>Kembali</span>
                </a>
            </div>

            <!-- ALERT -->
            <?php if ($pesan === 'berhasil'): ?>
            <div class="flex items-center space-x-3 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 px-5 py-3 rounded-xl text-sm font-semibold">
                <i class="fas fa-check-circle"></i><span>Data reject berhasil disimpan!</span>
            </div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
            <div class="flex items-center space-x-3 bg-red-500/10 border border-red-500/30 text-red-400 px-5 py-3 rounded-xl text-sm font-semibold">
                <i class="fas fa-exclamation-circle"></i><span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">

                <!-- FORM (3/5) -->
                <div class="lg:col-span-3 bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
                    <div class="px-6 py-5 border-b border-slate-800">
                        <h3 class="font-bold text-white"><i class="fas fa-plus-circle mr-2 text-red-400"></i>Catat Produk Reject</h3>
                        <p class="text-slate-400 text-xs mt-1">Isi semua field wajib untuk mencatat temuan QC</p>
                    </div>
                    <form method="POST" class="px-6 py-6 space-y-4">

                        <!-- Pilih Log Produksi -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                                Log Produksi <span class="text-red-400">*</span>
                            </label>
                            <select name="id_produksi" required
                                    class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-red-500 focus:ring-2 focus:ring-red-500/20 transition">
                                <option value="">-- Pilih Log Produksi --</option>
                                <?php if ($qProduksi): while ($p = mysqli_fetch_assoc($qProduksi)): ?>
                                    <option value="<?= $p['id_produksi'] ?>">
                                        #<?= $p['id_produksi'] ?> – <?= htmlspecialchars($p['nama_produk'] ?? 'Unknown') ?>
                                        (<?= $p['tanggal'] ?>)
                                    </option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>

                        <!-- Jumlah + Stasiun -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                                    Jumlah Reject <span class="text-red-400">*</span>
                                </label>
                                <input type="number" name="jumlah_reject" min="1" required placeholder="Contoh: 5"
                                       class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-red-500 focus:ring-2 focus:ring-red-500/20 transition">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                                    Stasiun Kerja <span class="text-red-400">*</span>
                                </label>
                                <select name="id_stasiun" required
                                        class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-red-500 focus:ring-2 focus:ring-red-500/20 transition">
                                    <option value="">-- Pilih Stasiun --</option>
                                    <?php if ($qStasiun): while ($s = mysqli_fetch_assoc($qStasiun)): ?>
                                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nama']) ?></option>
                                    <?php endwhile; endif; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Jenis Cacat -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                                Kategori Kerusakan <span class="text-red-400">*</span>
                            </label>
                            <select name="jenis_reject" required
                                    class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-red-500 focus:ring-2 focus:ring-red-500/20 transition">
                                <option value="">-- Pilih Kategori --</option>
                                <option value="Kerusakan Fisik">🔴 Kerusakan Fisik (Broken)</option>
                                <option value="Cacat Permukaan">🟠 Cacat Permukaan (Scratch)</option>
                                <option value="Salah Ukuran">🟡 Salah Ukuran (Dimensi)</option>
                                <option value="Tidak Berfungsi">🔵 Tidak Berfungsi (Malfungsi Elektrikal)</option>
                                <option value="Salah Warna">🟣 Salah Warna (Colour Defect)</option>
                                <option value="Lainnya">⚪ Lainnya</option>
                            </select>
                        </div>

                        <!-- Keterangan -->
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">
                                Keterangan <span class="text-slate-600 font-normal">(opsional)</span>
                            </label>
                            <textarea name="keterangan" rows="3"
                                      placeholder="Deskripsi tambahan tentang cacat yang ditemukan..."
                                      class="w-full bg-slate-800 border border-slate-700 text-white px-4 py-3 rounded-xl text-sm focus:outline-none focus:border-red-500 focus:ring-2 focus:ring-red-500/20 transition resize-none"></textarea>
                        </div>

                        <button type="submit"
                                class="w-full py-3.5 bg-red-600 hover:bg-red-500 text-white rounded-xl text-sm font-bold transition shadow-lg shadow-red-900/30">
                            <i class="fas fa-save mr-2"></i>Simpan Data Reject
                        </button>
                    </form>
                </div>

                <!-- PANEL KANAN (2/5) -->
                <div class="lg:col-span-2 space-y-5">

                    <!-- Total reject hari ini -->
                    <div class="bg-slate-900 border border-red-500/20 rounded-2xl p-6">
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-3">Total Reject Hari Ini</p>
                        <p class="text-5xl font-black mono text-red-400"><?= number_format($totalReject, 0, ',', '.') ?></p>
                        <p class="text-slate-500 text-xs mt-2">Unit produk cacat tercatat</p>
                        <div class="h-0.5 bg-red-500/30 rounded-full mt-4"></div>
                    </div>

                    <!-- Panduan -->
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                        <h4 class="font-bold text-white text-sm mb-4"><i class="fas fa-info-circle mr-2 text-blue-400"></i>Panduan Kategori</h4>
                        <div class="space-y-3 text-xs text-slate-400">
                            <div class="flex items-start space-x-2"><span class="w-2 h-2 rounded-full bg-red-400 mt-1.5 shrink-0"></span><div><strong class="text-slate-300">Broken</strong> — retak, patah, bengkok</div></div>
                            <div class="flex items-start space-x-2"><span class="w-2 h-2 rounded-full bg-orange-400 mt-1.5 shrink-0"></span><div><strong class="text-slate-300">Scratch</strong> — goresan, noda, baret</div></div>
                            <div class="flex items-start space-x-2"><span class="w-2 h-2 rounded-full bg-amber-400 mt-1.5 shrink-0"></span><div><strong class="text-slate-300">Dimensi</strong> — ukuran tidak sesuai standar</div></div>
                            <div class="flex items-start space-x-2"><span class="w-2 h-2 rounded-full bg-blue-400 mt-1.5 shrink-0"></span><div><strong class="text-slate-300">Malfungsi</strong> — produk tidak bekerja</div></div>
                            <div class="flex items-start space-x-2"><span class="w-2 h-2 rounded-full bg-purple-400 mt-1.5 shrink-0"></span><div><strong class="text-slate-300">Colour Defect</strong> — warna tidak sesuai spec</div></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABEL LOG -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-800">
                    <h3 class="font-bold text-white"><i class="fas fa-list mr-2 text-red-400"></i>Log Reject Hari Ini</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-800/60 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                <th class="px-6 py-4 text-left">Nama Produk</th>
                                <th class="px-6 py-4 text-center">Jumlah</th>
                                <th class="px-6 py-4 text-left">Kategori</th>
                                <th class="px-6 py-4 text-left">Stasiun</th>
                                <th class="px-6 py-4 text-left">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            <?php
                            $badgeMap = [
                                'Kerusakan Fisik' => 'bg-red-500/15 text-red-400',
                                'Salah Ukuran'    => 'bg-amber-500/15 text-amber-400',
                                'Cacat Permukaan' => 'bg-orange-500/15 text-orange-400',
                                'Salah Warna'     => 'bg-purple-500/15 text-purple-400',
                                'Tidak Berfungsi' => 'bg-blue-500/15 text-blue-400',
                            ];
                            if ($qLog && mysqli_num_rows($qLog) > 0):
                                while ($log = mysqli_fetch_assoc($qLog)):
                                    $jenis = $log['jenis'] ?? '-';
                                    $badge = $badgeMap[$jenis] ?? 'bg-slate-700 text-slate-300';
                            ?>
                            <tr class="row-hover transition">
                                <td class="px-6 py-4 font-semibold text-white"><?= htmlspecialchars($log['nama_produk'] ?? '–') ?></td>
                                <td class="px-6 py-4 text-center"><span class="mono font-black text-red-400 text-base"><?= $log['jumlah'] ?></span></td>
                                <td class="px-6 py-4"><span class="text-xs font-bold px-3 py-1 rounded-full <?= $badge ?>"><?= htmlspecialchars($jenis) ?></span></td>
                                <td class="px-6 py-4 text-slate-400"><?= htmlspecialchars($log['nama_stasiun'] ?? '–') ?></td>
                                <td class="px-6 py-4 text-slate-500 text-xs"><?= htmlspecialchars($log['ket'] ?: '–') ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-14 text-center">
                                    <div class="flex flex-col items-center space-y-3">
                                        <div class="w-14 h-14 bg-slate-800 rounded-2xl flex items-center justify-center">
                                            <i class="fas fa-check-double text-emerald-500 text-2xl"></i>
                                        </div>
                                        <p class="text-slate-500 font-medium">Belum ada reject hari ini 🎉</p>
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
