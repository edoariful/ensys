<?php
session_start();
include 'koneksi.php';

$username = $_POST['username'];
$password = md5($_POST['password']);

$login = mysqli_query($conn, "SELECT * FROM user WHERE username='$username' AND password='$password'");
$cek = mysqli_num_rows($login);

if ($cek > 0) {
    $data = mysqli_fetch_assoc($login);
    $db_role = $data['role'];

    $_SESSION['username'] = $username;
    $_SESSION['id_user'] = $data['id_user']; 

    if ($db_role == 'Manager_produksi') {
        $_SESSION['role'] = 'manager_produksi';

    } elseif ($db_role == 'Operator_produksi') {
        $_SESSION['role'] = 'operator_produksi';

    } elseif ($db_role == 'Operator_QC') {
        $_SESSION['role'] = 'qc';

    } elseif ($db_role == 'Warehouse') {
        $_SESSION['role'] = 'logistik';

    } elseif ($db_role == 'Admin') {
        $_SESSION['role'] = 'admin';

    } else {
        $_SESSION['role'] = strtolower($db_role);
    }

    header("Location: index.php");
    exit();

} else {
    header("Location: login.php?pesan=gagal");
    exit();
}
?>