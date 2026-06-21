<?php
session_start();
include 'koneksi.php';

$allowed = ['admin', 'logistik'];
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed)) {
    header("Location: index.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id'] ?? '');

if ($id) {
    if (mysqli_query($conn, "DELETE FROM $T_PRODUCT WHERE $K_PID = '$id'")) {
        header("Location: data_barang.php?pesan=berhasil_hapus");
    } else {
        header("Location: data_barang.php?pesan=gagal_hapus");
    }
} else {
    header("Location: data_barang.php");
}
exit;
?>
