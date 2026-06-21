<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama   = trim($_POST['nama_barang'] ?? '');
    $stok   = (int) ($_POST['stok'] ?? 0);
    $harga  = (float) ($_POST['harga_satuan'] ?? 0);
    $satuan = trim($_POST['satuan'] ?? '');

    if ($nama === '' || $satuan === '') {
        header("Location: tambah_barang.php?status=invalid");
        exit;
    }

    $stmt = mysqli_prepare($conn,
        "INSERT INTO $T_PRODUCT ($K_PNAME, $K_PSTOK, $K_PHARGA, $K_PSATUAN) VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "sids", $nama, $stok, $harga, $satuan);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: data_barang.php?status=sukses");
    } else {
        echo "Error: " . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
}
?>
