<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: daftar.php");
    exit();
}

$nama      = mysqli_real_escape_string($conn, trim($_POST['nama']));
$username  = mysqli_real_escape_string($conn, trim($_POST['username']));
$email     = mysqli_real_escape_string($conn, trim($_POST['email']));
$no_hp     = mysqli_real_escape_string($conn, trim($_POST['no_hp']));
$role      = mysqli_real_escape_string($conn, $_POST['role']);
$password  = $_POST['password'];
$konfirmasi = $_POST['konfirmasi'];

// Cek password cocok
if ($password !== $konfirmasi) {
    header("Location: daftar.php?pesan=password");
    exit();
}

// Cek username sudah ada
$cekUser = mysqli_query($conn, "SELECT id_user FROM user WHERE username = '$username'");
if (mysqli_num_rows($cekUser) > 0) {
    header("Location: daftar.php?pesan=gagal");
    exit();
}

// Ambil id_role dari tabel role
$qRole = mysqli_query($conn, "SELECT id_role FROM role WHERE nama_role = '$role'");
$dataRole = mysqli_fetch_assoc($qRole);
$id_role = $dataRole['id_role'] ?? 2; // default operator

$passwordHash = md5($password);

$sql = "INSERT INTO user (nama_user, username, password, email, no_hp, status_aktif, id_role, role)
        VALUES ('$nama', '$username', '$passwordHash', '$email', '$no_hp', 'aktif', $id_role, '$role')";

if (mysqli_query($conn, $sql)) {
    // Langsung login setelah daftar
    $newUser = mysqli_query($conn, "SELECT * FROM user WHERE username = '$username'");
    $data = mysqli_fetch_assoc($newUser);

    $_SESSION['username'] = $username;
    $_SESSION['id_user']  = $data['id_user'];

    // Set role session sama seperti proses_login.php
    $roleMap = [
        'Manager_produksi' => 'manager_produksi',
        'Operator_produksi' => 'operator_produksi',
        'Operator_QC'      => 'qc',
        'Warehouse'        => 'logistik',
        'Admin'            => 'admin',
    ];
    $_SESSION['role'] = $roleMap[$role] ?? strtolower($role);

    header("Location: index.php");
} else {
    header("Location: daftar.php?pesan=error");
}
exit();
