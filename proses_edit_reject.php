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
$jenis      = $_POST['jenis']      ?? '';
$keterangan = $_POST['keterangan'] ?? '';

if ($id_reject <= 0 || $jumlah <= 0 || empty($jenis)) {
    header("Location: dashboard_qc.php?error=invalid");
    exit;
}

$stmt = mysqli_prepare($conn,
    "UPDATE $T_REJECT
     SET $K_REJQTY  = ?,
         $K_REJJENIS = ?,
         $K_REJKET   = ?
     WHERE $K_REJID = ?"
);
mysqli_stmt_bind_param($stmt, "issi", $jumlah, $jenis, $keterangan, $id_reject);

if (mysqli_stmt_execute($stmt)) {
    header("Location: dashboard_qc.php?success=edit");
} else {
    header("Location: dashboard_qc.php?error=db");
}
mysqli_stmt_close($stmt);
exit;
