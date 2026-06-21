<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama   = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $stok   = $_POST['stok'];
    $harga  = $_POST['harga_satuan'];
    $satuan = mysqli_real_escape_string($conn, $_POST['satuan']);

    $sql = "INSERT INTO $T_PRODUCT ($K_PNAME, $K_PSTOK, $K_PHARGA, $K_PSATUAN) VALUES ('$nama', '$stok', '$harga', '$satuan')";
    
    if (mysqli_query($conn, $sql)) {
        header("Location: data_barang.php?status=sukses");
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>