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

$id_reject = (int) ($_POST['id_reject'] ?? 0);

if ($id_reject <= 0) {
    header("Location: dashboard_qc.php?error=invalid");
    exit;
}

$stmt = mysqli_prepare($conn, "DELETE FROM $T_REJECT WHERE $K_REJID = ?");
mysqli_stmt_bind_param($stmt, "i", $id_reject);

if (mysqli_stmt_execute($stmt)) {
    header("Location: dashboard_qc.php?success=hapus");
} else {
    header("Location: dashboard_qc.php?error=db");
}
mysqli_stmt_close($stmt);
exit;
