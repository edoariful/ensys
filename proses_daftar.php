<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: daftar.php");
    exit();
}

$nama       = trim($_POST['nama'] ?? '');
$username   = trim($_POST['username'] ?? '');
$email      = trim($_POST['email'] ?? '');
$no_hp      = trim($_POST['no_hp'] ?? '');
$role       = $_POST['role'] ?? '';
$password   = $_POST['password'] ?? '';
$konfirmasi = $_POST['konfirmasi'] ?? '';

// Validasi dasar
if ($nama === '' || $username === '' || $email === '' || $no_hp === '' || $role === '' || $password === '') {
    header("Location: daftar.php?pesan=error");
    exit();
}

// Cek password cocok
if ($password !== $konfirmasi) {
    header("Location: daftar.php?pesan=password");
    exit();
}

// Cek panjang password minimal
if (strlen($password) < 6) {
    header("Location: daftar.php?pesan=error");
    exit();
}

// Cek username sudah ada - prepared statement
$cek = mysqli_prepare($conn, "SELECT id_user FROM user WHERE username = ?");
mysqli_stmt_bind_param($cek, "s", $username);
mysqli_stmt_execute($cek);
$cekResult = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($cekResult) > 0) {
    header("Location: daftar.php?pesan=gagal");
    exit();
}
mysqli_stmt_close($cek);

// Ambil id_role dari tabel role - prepared statement
$qRole = mysqli_prepare($conn, "SELECT id_role FROM role WHERE nama_role = ?");
mysqli_stmt_bind_param($qRole, "s", $role);
mysqli_stmt_execute($qRole);
$roleResult = mysqli_stmt_get_result($qRole);
$dataRole = mysqli_fetch_assoc($roleResult);
$id_role = $dataRole['id_role'] ?? 2; // default operator
mysqli_stmt_close($qRole);

// Hash password dengan bcrypt (jauh lebih aman dari MD5)
$passwordHash = password_hash($password, PASSWORD_BCRYPT);

// Insert user baru - prepared statement
$insert = mysqli_prepare($conn,
    "INSERT INTO user (nama_user, username, password, email, no_hp, status_aktif, id_role, role)
     VALUES (?, ?, ?, ?, ?, 'aktif', ?, ?)"
);
mysqli_stmt_bind_param($insert, "sssssis", $nama, $username, $passwordHash, $email, $no_hp, $id_role, $role);

if (mysqli_stmt_execute($insert)) {
    $newUserId = mysqli_insert_id($conn);

    $_SESSION['username'] = $username;
    $_SESSION['id_user']  = $newUserId;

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
mysqli_stmt_close($insert);
exit();
