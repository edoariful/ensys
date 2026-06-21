<?php
session_start();
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = $_POST['product_id'];
    $jumlah     = $_POST['jumlah'];
    // PERBAIKAN: Gabungkan tanggal dari form + jam otomatis server
$tanggal_form = $_POST['tanggal']; // tanggal dipilih operator dari form
$jam_sekarang = date('H:i:s');     // jam otomatis dari server
$tanggal = $tanggal_form . ' ' . $jam_sekarang;
    $user_id    = $_SESSION['id_user'];
    $id_stasiun = 1; // ← hardcode stasiun utama

    $checkCols = mysqli_query($conn, "SHOW COLUMNS FROM $T_LOG");
    $fields = [];
    while($c = mysqli_fetch_assoc($checkCols)) { $fields[] = $c['Field']; }

    $cols = ["$K_LPID", "$K_LQTY", "$K_LTGL"];
    $vals = ["'$product_id'", "'$jumlah'", "'$tanggal'"];

    // Tambah id_user
    if (in_array('id_user', $fields)) {
        $cols[] = 'id_user';
        $vals[] = "'$user_id'";
    }

    // Tambah id_stasiun
    if (in_array('id_stasiun', $fields)) {
        $cols[] = 'id_stasiun';
        $vals[] = "'$id_stasiun'";
    }

    if (in_array('kondisi_stasiun', $fields)) { $cols[] = 'kondisi_stasiun'; $vals[] = "'Normal'"; }
    if (in_array('status_notif', $fields))    { $cols[] = 'status_notif';    $vals[] = "'Belum Dibaca'"; }

    $sql_log = "INSERT INTO $T_LOG (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";

    if (mysqli_query($conn, $sql_log)) {
        mysqli_query($conn, "UPDATE $T_PRODUCT SET $K_PSTOK = $K_PSTOK + $jumlah WHERE $K_PID = '$product_id'");
        header("Location: index.php?pesan=produksi_berhasil");
    } else {
        echo "Gagal: " . mysqli_error($conn);
    }
}
?>