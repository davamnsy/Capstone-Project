<?php
// Koneksi ke Database PDAM Tirta Musi
$host = "localhost";
$user = "root";
$password = "";
$dbname = "tirta_musi";

// Buat koneksi
$conn = mysqli_connect($host, $user, $password, $dbname);

// Cek koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8");

// Fungsi untuk membersihkan input
function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    $data = mysqli_real_escape_string($conn, $data);
    return $data;
}

// Fungsi untuk cek login
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Fungsi untuk cek role
function get_user_role() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : '';
}

// Fungsi redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Fungsi untuk format mata uang
function format_rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Fungsi untuk format tanggal
function format_tanggal($tanggal) {
    return date('d/m/Y H:i', strtotime($tanggal));
}

// Fungsi untuk format tanggal saja
function format_tanggal_saja($tanggal) {
    return date('d/m/Y', strtotime($tanggal));
}
?>