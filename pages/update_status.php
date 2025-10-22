<?php
session_start();
require_once '../koneksi.php';

// Cek login dan role
if (!is_logged_in() || get_user_role() != 'admin') {
    header('Location: ../index.php');
    exit();
}

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id_pengaduan = clean_input($_GET['id']);
    $status = clean_input($_GET['status']);
    
    // Validasi status
    $valid_statuses = ['baru', 'proses', 'selesai'];
    if (in_array($status, $valid_statuses)) {
        $query = "UPDATE pengaduan SET status = '$status' WHERE id_pengaduan = $id_pengaduan";
        mysqli_query($conn, $query);
    }
}

// Redirect back
header('Location: tanggapan_admin.php?id=' . $id_pengaduan);
exit();
?>