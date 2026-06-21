<?php
session_start();
include 'koneksi.php';

$allowed = ['admin', 'logistik'];
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed)) {
    header("Location: index.php");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "DELETE FROM $T_PRODUCT WHERE $K_PID = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: data_barang.php?pesan=berhasil_hapus");
    } else {
        header("Location: data_barang.php?pesan=gagal_hapus");
    }
    mysqli_stmt_close($stmt);
} else {
    header("Location: data_barang.php");
}
exit;
?>
