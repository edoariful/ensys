<?php
session_start();
include 'koneksi.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header("Location: login.php?pesan=gagal");
    exit();
}

// Prepared statement - aman dari SQL Injection
$stmt = mysqli_prepare($conn, "SELECT * FROM user WHERE username = ?");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    $data = mysqli_fetch_assoc($result);
    $storedHash = $data['password'];

    $passwordValid = false;

    // Cek apakah hash format bcrypt (password_hash) atau masih MD5 (akun lama)
    if (password_verify($password, $storedHash)) {
        // Password bcrypt cocok
        $passwordValid = true;
    } elseif (md5($password) === $storedHash) {
        // Akun lama masih pakai MD5, tapi password benar
        $passwordValid = true;

        // Auto-upgrade ke bcrypt supaya makin aman ke depannya
        $newHash = password_hash($password, PASSWORD_BCRYPT);
        $upd = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE id_user = ?");
        mysqli_stmt_bind_param($upd, "si", $newHash, $data['id_user']);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);
    }

    if ($passwordValid) {
        $db_role = $data['role'];

        $_SESSION['username'] = $data['username'];
        $_SESSION['id_user']  = $data['id_user'];

        $roleMap = [
            'Manager_produksi' => 'manager_produksi',
            'Operator_produksi' => 'operator_produksi',
            'Operator_QC'      => 'qc',
            'Warehouse'        => 'logistik',
            'Admin'            => 'admin',
        ];
        $_SESSION['role'] = $roleMap[$db_role] ?? strtolower($db_role);

        header("Location: index.php");
        exit();
    }
}

// Username tidak ditemukan atau password salah
header("Location: login.php?pesan=gagal");
exit();
