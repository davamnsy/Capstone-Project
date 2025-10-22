<?php
session_start();
require_once 'koneksi.php';

// Cek login dan role
if (!is_logged_in() || get_user_role() != 'admin') {
    redirect('index.php');
}

// Ambil data statistik
$total_pelanggan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='pelanggan'"))['total'];
$total_pengaduan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan"))['total'];
$pengaduan_baru = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status='baru'"))['total'];
$pengaduan_proses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status='proses'"))['total'];
$pengaduan_selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pengaduan WHERE status='selesai'"))['total'];
$total_tunggakan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tunggakan WHERE status_bayar='belum_bayar'"))['total'];

// Ambil pengaduan terbaru
$query_pengaduan = "SELECT p.*, u.nama, u.email 
                    FROM pengaduan p 
                    JOIN users u ON p.id_user = u.id_user 
                    ORDER BY p.tanggal_pengaduan DESC 
                    LIMIT 5";
$result_pengaduan = mysqli_query($conn, $query_pengaduan);

// Ambil tunggakan terbaru
$query_tunggakan = "SELECT t.*, u.nama, u.email 
                    FROM tunggakan t 
                    JOIN users u ON t.id_user = u.id_user 
                    WHERE t.status_bayar='belum_bayar' 
                    ORDER BY t.tanggal_jatuh_tempo ASC 
                    LIMIT 5";
$result_tunggakan = mysqli_query($conn, $query_tunggakan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - PDAM Tirta Musi</title>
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
        .stat-card.purple { border-left-color: #845ec2; }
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
        .stat-card.purple .stat-icon { background: rgba(132, 94, 194, 0.1); color: #845ec2; }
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
                <a class="nav-link active" href="admin_dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a class="nav-link" href="pages/pengaduan_list.php">
                    <i class="fas fa-comments"></i>
                    <span>Pengaduan</span>
                </a>
                <a class="nav-link" href="pages/tunggakan.php">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Tunggakan</span>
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
                    <h4 class="mb-0">Dashboard Admin</h4>
                    <small class="text-muted">Selamat datang, <?php echo $_SESSION['nama']; ?></small>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                    </div>
                    <div>
                        <div class="fw-bold"><?php echo $_SESSION['nama']; ?></div>
                        <small class="text-muted">Administrator</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card blue">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_pelanggan); ?></div>
                    <div class="stat-label">Total Pelanggan</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card green">
                    <div class="stat-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_pengaduan); ?></div>
                    <div class="stat-label">Total Pengaduan</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card orange">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($pengaduan_baru + $pengaduan_proses); ?></div>
                    <div class="stat-label">Pengaduan Aktif</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card red">
                    <div class="stat-icon">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_tunggakan); ?></div>
                    <div class="stat-label">Tunggakan Aktif</div>
                </div>
            </div>
        </div>

        <!-- Recent Complaints and Overdue Payments -->
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="content-card">
                    <h5><i class="fas fa-comments me-2"></i>Pengaduan Terbaru</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Pelanggan</th>
                                    <th>Judul</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($pengaduan = mysqli_fetch_assoc($result_pengaduan)): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-2" style="width: 35px; height: 35px; font-size: 12px;">
                                                <?php echo strtoupper(substr($pengaduan['nama'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo $pengaduan['nama']; ?></div>
                                                <small class="text-muted"><?php echo $pengaduan['email']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $pengaduan['judul_pengaduan']; ?></td>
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
                                        <a href="pages/tanggapan_admin.php?id=<?php echo $pengaduan['id_pengaduan']; ?>" 
                                           class="btn btn-sm btn-primary btn-action">
                                            <i class="fas fa-reply me-1"></i>Tanggapi
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 mb-4">
                <div class="content-card">
                    <h5><i class="fas fa-chart-pie me-2"></i>Status Pengaduan</h5>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Baru</span>
                            <span class="badge bg-danger"><?php echo $pengaduan_baru; ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-danger" style="width: <?php echo $total_pengaduan > 0 ? ($pengaduan_baru / $total_pengaduan * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Diproses</span>
                            <span class="badge bg-warning"><?php echo $pengaduan_proses; ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-warning" style="width: <?php echo $total_pengaduan > 0 ? ($pengaduan_proses / $total_pengaduan * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Selesai</span>
                            <span class="badge bg-success"><?php echo $pengaduan_selesai; ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: <?php echo $total_pengaduan > 0 ? ($pengaduan_selesai / $total_pengaduan * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>