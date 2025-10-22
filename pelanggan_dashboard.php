<?php
session_start();
require_once 'koneksi.php';

// Cek login dan role
if (!is_logged_in() || get_user_role() != 'pelanggan') {
    redirect('index.php');
}

$user_id = $_SESSION['user_id'];

// Ambil data pengaduan user
$query_pengaduan = "SELECT * FROM pengaduan WHERE id_user = $user_id ORDER BY tanggal_pengaduan DESC LIMIT 5";
$result_pengaduan = mysqli_query($conn, $query_pengaduan);

// Ambil data tunggakan user
$query_tunggakan = "SELECT * FROM tunggakan WHERE id_user = $user_id ORDER BY tanggal_jatuh_tempo ASC LIMIT 5";
$result_tunggakan = mysqli_query($conn, $query_tunggakan);

// Statistik
$total_pengaduan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_user = $user_id"))['total'];
$pengaduan_selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE id_user = $user_id AND status='selesai'"))['total'];
$total_tunggakan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tunggakan WHERE id_user = $user_id AND status_bayar='belum_bayar'"))['total'];
$total_tagihan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(jumlah_tagihan) as total FROM tunggakan WHERE id_user = $user_id AND status_bayar='belum_bayar'"))['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelanggan - PDAM Tirta Musi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 250px;
            z-index: 1000;
        }
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }
        .sidebar-menu {
            padding: 20px 0;
        }
        .sidebar-menu .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            border-radius: 0;
            transition: all 0.3s;
        }
        .sidebar-menu .nav-link:hover,
        .sidebar-menu .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        .sidebar-menu .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .top-header {
            background: white;
            padding: 15px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border-left: 4px solid;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .stat-card.blue { border-left-color: #0077b6; }
        .stat-card.green { border-left-color: #06ffa5; }
        .stat-card.orange { border-left-color: #ff9500; }
        .stat-card.red { border-left-color: #ff6b6b; }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        .stat-card.blue .stat-icon { background: rgba(0, 119, 182, 0.1); color: #0077b6; }
        .stat-card.green .stat-icon { background: rgba(6, 255, 165, 0.1); color: #06ffa5; }
        .stat-card.orange .stat-icon { background: rgba(255, 149, 0, 0.1); color: #ff9500; }
        .stat-card.red .stat-icon { background: rgba(255, 107, 107, 0.1); color: #ff6b6b; }
        .stat-number {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .stat-label {
            color: #6c757d;
            font-size: 14px;
            font-weight: 500;
        }
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        .content-card h5 {
            margin-bottom: 20px;
            color: #333;
            font-weight: 600;
        }
        .table {
            border-radius: 10px;
            overflow: hidden;
        }
        .table thead th {
            background: #f8f9fa;
            border: none;
            font-weight: 600;
            color: #495057;
            padding: 15px;
        }
        .table tbody td {
            padding: 15px;
            vertical-align: middle;
            border-color: #f1f3f5;
        }
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 12px;
        }
        .btn-action {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 500;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        .quick-action {
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s;
        }
        .quick-action:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 180, 216, 0.3);
            color: white;
        }
        .quick-action i {
            font-size: 48px;
            margin-bottom: 15px;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            .sidebar-header h3,
            .sidebar-menu .nav-link span {
                display: none;
            }
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-tint fa-2x mb-2"></i>
            <h3>PDAM Tirta Musi</h3>
            <small>Seberang Ulu 2</small>
        </div>
        <div class="sidebar-menu">
            <nav class="nav flex-column">
                <a class="nav-link active" href="pelanggan_dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a class="nav-link" href="pages/pengaduan_tambah.php">
                    <i class="fas fa-plus-circle"></i>
                    <span>Buat Pengaduan</span>
                </a>
                <a class="nav-link" href="pages/pengaduan_list.php">
                    <i class="fas fa-list"></i>
                    <span>Riwayat Pengaduan</span>
                </a>
                <a class="nav-link" href="pages/tunggakan.php">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Tagihan Saya</span>
                </a>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Header -->
        <div class="top-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0">Dashboard Pelanggan</h4>
                    <small class="text-muted">Selamat datang, <?php echo $_SESSION['nama']; ?></small>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                    </div>
                    <div>
                        <div class="fw-bold"><?php echo $_SESSION['nama']; ?></div>
                        <small class="text-muted">Pelanggan</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <a href="pages/pengaduan_tambah.php" class="quick-action text-decoration-none d-block">
                    <i class="fas fa-plus-circle"></i>
                    <h5>Buat Pengaduan Baru</h5>
                    <p>Laporkan masalah air Anda</p>
                </a>
            </div>
            <div class="col-md-6 mb-3">
                <a href="pages/tunggakan.php" class="quick-action text-decoration-none d-block">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <h5>Lihat Tagihan</h5>
                    <p>Cek status pembayaran Anda</p>
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card blue">
                    <div class="stat-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_pengaduan); ?></div>
                    <div class="stat-label">Total Pengaduan</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card green">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($pengaduan_selesai); ?></div>
                    <div class="stat-label">Selesai</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card orange">
                    <div class="stat-icon">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_tunggakan); ?></div>
                    <div class="stat-label">Tagihan Aktif</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card red">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number"><?php echo format_rupiah($total_tagihan); ?></div>
                    <div class="stat-label">Total Tunggakan</div>
                </div>
            </div>
        </div>

        <!-- Recent Complaints and Bills -->
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="fas fa-history me-2"></i>Pengaduan Saya</h5>
                        <a href="pages/pengaduan_list.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result_pengaduan) > 0): ?>
                                    <?php while ($pengaduan = mysqli_fetch_assoc($result_pengaduan)): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?php echo $pengaduan['judul_pengaduan']; ?></div>
                                            <small class="text-muted"><?php echo substr($pengaduan['isi_pengaduan'], 0, 50); ?>...</small>
                                        </td>
                                        <td>
                                            <?php
                                            $status_class = '';
                                            switch($pengaduan['status']) {
                                                case 'baru': $status_class = 'bg-danger'; break;
                                                case 'proses': $status_class = 'bg-warning'; break;
                                                case 'selesai': $status_class = 'bg-success'; break;
                                            }
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst($pengaduan['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo format_tanggal($pengaduan['tanggal_pengaduan']); ?></td>
                                        <td>
                                            <a href="pages/pengaduan_list.php#detail-<?php echo $pengaduan['id_pengaduan']; ?>" 
                                               class="btn btn-sm btn-primary btn-action">
                                                <i class="fas fa-eye me-1"></i>Detail
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">
                                            <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                            Belum ada pengaduan
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 mb-4">
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="fas fa-bell me-2"></i>Notifikasi</h5>
                    </div>
                    <?php if ($total_tunggakan > 0): ?>
                        <div class="alert alert-warning" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong><?php echo $total_tunggakan; ?> tagihan</strong> belum dibayar
                        </div>
                    <?php endif; ?>
                    
                    <?php 
                    $query_aktif = "SELECT COUNT(*) as total FROM pengaduan WHERE id_user = $user_id AND status IN ('baru', 'proses')";
                    $pengaduan_aktif = mysqli_fetch_assoc(mysqli_query($conn, $query_aktif))['total'];
                    ?>
                    <?php if ($pengaduan_aktif > 0): ?>
                        <div class="alert alert-info" role="alert">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong><?php echo $pengaduan_aktif; ?> pengaduan</strong> sedang diproses
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($total_tunggakan == 0 && $pengaduan_aktif == 0): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            Semua tagihan sudah lunas dan tidak ada pengaduan aktif
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-3">
                        <h6 class="mb-3">Layanan Cepat</h6>
                        <div class="d-grid gap-2">
                            <a href="tel:112" class="btn btn-outline-danger btn-sm">
                                <i class="fas fa-phone me-2"></i>Call Center (112)
                            </a>
                            <a href="mailto:info@tirtamusi.com" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-envelope me-2"></i>Email Support
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>