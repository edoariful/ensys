<?php
session_start();
include 'koneksi.php';

// Hanya role qc dan admin yang boleh
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['qc', 'admin'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard_qc.php");
    exit;
}

$id_reject  = (int) ($_POST['id_reject'] ?? 0);
$jumlah     = (int) ($_POST['jumlah']    ?? 0);
$jenis      = mysqli_real_escape_string($conn, $_POST['jenis']      ?? '');
$keterangan = mysqli_real_escape_string($conn, $_POST['keterangan'] ?? '');

if ($id_reject <= 0 || $jumlah <= 0 || empty($jenis)) {
    header("Location: dashboard_qc.php?error=invalid");
    exit;
}

$sql = "UPDATE $T_REJECT
        SET $K_REJQTY  = $jumlah,
            $K_REJJENIS = '$jenis',
            $K_REJKET   = '$keterangan'
        WHERE $K_REJID = $id_reject";

if (mysqli_query($conn, $sql)) {
    header("Location: dashboard_qc.php?success=edit");
} else {
    header("Location: dashboard_qc.php?error=db");
}
exit;
