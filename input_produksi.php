<?php
session_start();
include 'koneksi.php';

// PERBAIKAN: Sesuaikan role dengan nilai yang disimpan di proses_login.php
// Role yang valid: 'admin', 'manager_produksi', 'operator_produksi'
$allowed_roles = ['admin', 'manager_produksi', 'operator_produksi'];

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: index.php");
    exit;
}

//  — variabel $K_PID, $K_PNAME, $T_PRODUCT berasal dari koneksi.php
$barang_query = mysqli_query($conn, "SELECT $K_PID as id, $K_PNAME as nama_barang FROM $T_PRODUCT");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Input Produksi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md border-t-4 border-blue-600">
        <h2 class="text-2xl font-bold text-slate-800 mb-6">
            <i class="fas fa-industry text-blue-600 mr-3"></i>Catat Hasil Produksi
        </h2>
        <form action="proses_produksi.php" method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-bold text-slate-600 mb-2">Pilih Barang</label>
                <select name="product_id" required class="w-full px-4 py-2 border rounded-lg bg-gray-50">
                    <option value="">-- Pilih Barang --</option>
                    <?php while($b = mysqli_fetch_assoc($barang_query)): ?>
                        <option value="<?= htmlspecialchars($b['id']) ?>">
                            <?= htmlspecialchars($b['nama_barang']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-600 mb-2">Jumlah Produksi</label>
                <input type="number" name="jumlah" min="1" required class="w-full px-4 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-600 mb-2">Tanggal Produksi</label>
                <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required class="w-full px-4 py-2 border rounded-lg">
            </div>
            <div class="pt-4 flex space-x-3">
                <a href="index.php" class="flex-1 text-center py-2 bg-gray-100 rounded-lg">Batal</a>
                <button type="submit" class="flex-1 py-2 bg-blue-600 text-white rounded-lg font-bold">
                    Simpan Log
                </button>
            </div>
        </form>
    </div>
</body>
</html>