<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = $_POST['product_id'] ?? '';
    $jumlah     = (int) ($_POST['jumlah'] ?? 0);
    $tanggal_form = $_POST['tanggal'] ?? date('Y-m-d');
    $jam_sekarang = date('H:i:s');
    $tanggal    = $tanggal_form . ' ' . $jam_sekarang;
    $user_id    = $_SESSION['id_user'] ?? 0;
    $id_stasiun = 1; // hardcode stasiun utama

    if ($product_id === '' || $jumlah <= 0) {
        header("Location: input_produksi.php?pesan=invalid");
        exit;
    }

    // Cek kolom yang tersedia di tabel (nama tabel tidak bisa di-bind, aman karena dari koneksi.php bukan input user)
    $checkCols = mysqli_query($conn, "SHOW COLUMNS FROM $T_LOG");
    $fields = [];
    while ($c = mysqli_fetch_assoc($checkCols)) { $fields[] = $c['Field']; }

    $cols  = [$K_LPID, $K_LQTY, $K_LTGL];
    $types = "iis"; // int, int, string
    $vals  = [(int)$product_id, $jumlah, $tanggal];

    if (in_array('id_user', $fields)) {
        $cols[] = 'id_user';
        $types .= "i";
        $vals[] = (int) $user_id;
    }

    if (in_array('id_stasiun', $fields)) {
        $cols[] = 'id_stasiun';
        $types .= "i";
        $vals[] = $id_stasiun;
    }

    if (in_array('kondisi_stasiun', $fields)) {
        $cols[] = 'kondisi_stasiun';
        $types .= "s";
        $vals[] = 'Normal';
    }

    if (in_array('status_notif', $fields)) {
        $cols[] = 'status_notif';
        $types .= "s";
        $vals[] = 'Belum Dibaca';
    }

    $placeholders = implode(', ', array_fill(0, count($cols), '?'));
    $colNames     = implode(', ', $cols);

    $sql_log = "INSERT INTO $T_LOG ($colNames) VALUES ($placeholders)";
    $stmt = mysqli_prepare($conn, $sql_log);
    mysqli_stmt_bind_param($stmt, $types, ...$vals);

    if (mysqli_stmt_execute($stmt)) {
        // Update stok produk - prepared statement
        $updStmt = mysqli_prepare($conn, "UPDATE $T_PRODUCT SET $K_PSTOK = $K_PSTOK + ? WHERE $K_PID = ?");
        mysqli_stmt_bind_param($updStmt, "ii", $jumlah, $product_id);
        mysqli_stmt_execute($updStmt);
        mysqli_stmt_close($updStmt);

        header("Location: index.php?pesan=produksi_berhasil");
    } else {
        echo "Gagal: " . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
}
?>
