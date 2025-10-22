<?php
session_start();
require_once '../koneksi.php';

// Cek login
if (!is_logged_in()) {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = get_user_role();

// Handle CRUD operations
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_tunggakan'])) {
        // Add tunggakan (admin only)
        if ($user_role == 'admin') {
            $id_user = clean_input($_POST['id_user']);
            $bulan_tagihan = clean_input($_POST['bulan_tagihan']);
            $jumlah_tagihan = clean_input($_POST['jumlah_tagihan']);
            $tanggal_jatuh_tempo = clean_input($_POST['tanggal_jatuh_tempo']);
            
            $query = "INSERT INTO tunggakan (id_user, bulan_tagihan, jumlah_tagihan, tanggal_jatuh_tempo) 
                      VALUES ('$id_user', '$bulan_tagihan', '$jumlah_tagihan', '$tanggal_jatuh_tempo')";
            mysqli_query($conn, $query);
            $success = "Tunggakan berhasil ditambahkan!";
        }
    } elseif (isset($_POST['edit_tunggakan'])) {
        // Edit tunggakan (admin only)
        if ($user_role == 'admin') {
            $id_tunggakan = clean_input($_POST['id_tunggakan']);
            $bulan_tagihan = clean_input($_POST['bulan_tagihan']);
            $jumlah_tagihan = clean_input($_POST['jumlah_tagihan']);
            $status_bayar = clean_input($_POST['status_bayar']);
            $tanggal_jatuh_tempo = clean_input($_POST['tanggal_jatuh_tempo']);
            
            $query = "UPDATE tunggakan 
                      SET bulan_tagihan = '$bulan_tagihan', 
                          jumlah_tagihan = '$jumlah_tagihan', 
                          status_bayar = '$status_bayar',
                          tanggal_jatuh_tempo = '$tanggal_jatuh_tempo'
                      WHERE id_tunggakan = $id_tunggakan";
            mysqli_query($conn, $query);
            $success = "Tunggakan berhasil diperbarui!";
        }
    } elseif (isset($_POST['delete_tunggakan'])) {
        // Delete tunggakan (admin only)
        if ($user_role == 'admin') {
            $id_tunggakan = clean_input($_POST['id_tunggakan']);
            $query = "DELETE FROM tunggakan WHERE id_tunggakan = $id_tunggakan";
            mysqli_query($conn, $query);
            $success = "Tunggakan berhasil dihapus!";
        }
    } elseif (isset($_POST['bayar_tunggakan'])) {
        // Mark as paid (pelanggan)
        if ($user_role == 'pelanggan') {
            $id_tunggakan = clean_input($_POST['id_tunggakan']);
            $query = "UPDATE tunggakan SET status_bayar = 'sudah_bayar' WHERE id_tunggakan = $id_tunggakan AND id_user = $user_id";
            mysqli_query($conn, $query);
            $success = "Pembayaran berhasil dicatat!";
        }
    }
}

// Query berdasarkan role
if ($user_role == 'admin') {
    $query = "SELECT t.*, u.nama, u.email 
              FROM tunggakan t 
              JOIN users u ON t.id_user = u.id_user 
              ORDER BY t.tanggal_jatuh_tempo ASC";
    
    // Get all users for dropdown
    $query_users = "SELECT id_user, nama, email FROM users WHERE role = 'pelanggan' ORDER BY nama";
    $result_users = mysqli_query($conn, $query_users);
} else {
    $query = "SELECT * FROM tunggakan WHERE id_user = $user_id ORDER BY tanggal_jatuh_tempo ASC";
}

$result = mysqli_query($conn, $query);

// Calculate statistics
if ($user_role == 'admin') {
    $total_tunggakan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tunggakan WHERE status_bayar='belum_bayar'"))['total'];
    $total_tagihan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(jumlah_tagihan) as total FROM tunggakan WHERE status_bayar='belum_bayar'"))['total'];
} else {
    $total_tunggakan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tunggakan WHERE id_user = $user_id AND status_bayar='belum_bayar'"))['total'];
    $total_tagihan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(jumlah_tagihan) as total FROM tunggakan WHERE id_user = $user_id AND status_bayar='belum_bayar'"))['total'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Tunggakan - PDAM Tirta Musi</title>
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
        .stat-card.red { border-left-color: #ff6b6b; }
        .stat-card.green { border-left-color: #06ffa5; }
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
        .stat-card.red .stat-icon { background: rgba(255, 107, 107, 0.1); color: #ff6b6b; }
        .stat-card.green .stat-icon { background: rgba(6, 255, 165, 0.1); color: #06ffa5; }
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
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            font-size: 14px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #00b4d8;
            box-shadow: 0 0 0 0.2rem rgba(0, 180, 216, 0.25);
        }
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        .modal-header {
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        .btn-primary {
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 180, 216, 0.3);
        }
        .overdue {
            background: rgba(255, 107, 107, 0.1);
            color: #ff6b6b;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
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
                <a class="nav-link" href="<?php echo $user_role == 'admin' ? '../admin_dashboard.php' : '../pelanggan_dashboard.php'; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a class="nav-link" href="pengaduan_list.php">
                    <i class="fas fa-comments"></i>
                    <span>Pengaduan</span>
                </a>
                <a class="nav-link active" href="tunggakan.php">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Tagihan</span>
                </a>
                <a class="nav-link" href="../logout.php">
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
                    <h4 class="mb-0">
                        <?php echo $user_role == 'admin' ? 'Data Tunggakan Pelanggan' : 'Tagihan Saya'; ?>
                    </h4>
                    <small class="text-muted">
                        Kelola data tagihan air PDAM
                    </small>
                </div>
                <div>
                    <?php if ($user_role == 'admin'): ?>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="fas fa-plus me-2"></i>Tambah Tunggakan
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Success Message -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-6 mb-3">
                <div class="stat-card red">
                    <div class="stat-icon">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_tunggakan); ?></div>
                    <div class="stat-label">Tagihan Belum Bayar</div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="stat-card green">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number"><?php echo format_rupiah($total_tagihan); ?></div>
                    <div class="stat-label">Total Tunggakan</div>
                </div>
            </div>
        </div>

        <!-- Tunggakan Table -->
        <div class="content-card">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <?php if ($user_role == 'admin'): ?>
                                <th>Pelanggan</th>
                            <?php endif; ?>
                            <th>Bulan Tagihan</th>
                            <th>Jumlah</th>
                            <th>Jatuh Tempo</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($tunggakan = mysqli_fetch_assoc($result)): ?>
                                <?php
                                $is_overdue = (strtotime($tunggakan['tanggal_jatuh_tempo']) < strtotime(date('Y-m-d'))) 
                                            && $tunggakan['status_bayar'] == 'belum_bayar';
                                ?>
                                <tr>
                                    <?php if ($user_role == 'admin'): ?>
                                        <td>
                                            <div class="fw-bold"><?php echo $tunggakan['nama']; ?></div>
                                            <small class="text-muted"><?php echo $tunggakan['email']; ?></small>
                                        </td>
                                    <?php endif; ?>
                                    <td>
                                        <?php echo $tunggakan['bulan_tagihan']; ?>
                                        <?php if ($is_overdue): ?>
                                            <span class="overdue ms-2">OVERDUE</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold"><?php echo format_rupiah($tunggakan['jumlah_tagihan']); ?></td>
                                    <td><?php echo format_tanggal_saja($tunggakan['tanggal_jatuh_tempo']); ?></td>
                                    <td>
                                        <?php if ($tunggakan['status_bayar'] == 'sudah_bayar'): ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-check me-1"></i>Sudah Bayar
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">
                                                <i class="fas fa-clock me-1"></i>Belum Bayar
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($user_role == 'admin'): ?>
                                            <button class="btn btn-sm btn-warning btn-action" 
                                                    onclick="editTunggapan(<?php echo htmlspecialchars(json_encode($tunggakan)); ?>)">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </button>
                                            <button class="btn btn-sm btn-danger btn-action" 
                                                    onclick="deleteTunggakan(<?php echo $tunggakan['id_tunggakan']; ?>)">
                                                <i class="fas fa-trash me-1"></i>Hapus
                                            </button>
                                        <?php else: ?>
                                            <?php if ($tunggakan['status_bayar'] == 'belum_bayar'): ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="id_tunggakan" value="<?php echo $tunggakan['id_tunggakan']; ?>">
                                                    <button type="submit" name="bayar_tunggakan" 
                                                            class="btn btn-sm btn-success btn-action"
                                                            onclick="return confirm('Yakin ingin mencatat pembayaran ini?')">
                                                        <i class="fas fa-check me-1"></i>Bayar
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-success">
                                                    <i class="fas fa-check-circle"></i> Lunas
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo $user_role == 'admin' ? '6' : '5'; ?>" class="text-center text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                    Belum ada data tunggakan
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Modal (Admin Only) -->
    <?php if ($user_role == 'admin'): ?>
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Tunggakan Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="id_user" class="form-label">Pelanggan</label>
                            <select class="form-select" name="id_user" required>
                                <option value="">Pilih Pelanggan</option>
                                <?php while ($user = mysqli_fetch_assoc($result_users)): ?>
                                    <option value="<?php echo $user['id_user']; ?>">
                                        <?php echo $user['nama']; ?> (<?php echo $user['email']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="bulan_tagihan" class="form-label">Bulan Tagihan</label>
                            <input type="text" class="form-control" name="bulan_tagihan" required 
                                   placeholder="Contoh: September 2025">
                        </div>
                        <div class="mb-3">
                            <label for="jumlah_tagihan" class="form-label">Jumlah Tagihan</label>
                            <input type="number" class="form-control" name="jumlah_tagihan" required 
                                   min="0" step="0.01" placeholder="0">
                        </div>
                        <div class="mb-3">
                            <label for="tanggal_jatuh_tempo" class="form-label">Tanggal Jatuh Tempo</label>
                            <input type="date" class="form-control" name="tanggal_jatuh_tempo" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="add_tunggakan" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Tunggakan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id_tunggakan" id="edit_id_tunggakan">
                        <div class="mb-3">
                            <label for="edit_bulan_tagihan" class="form-label">Bulan Tagihan</label>
                            <input type="text" class="form-control" name="bulan_tagihan" id="edit_bulan_tagihan" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_jumlah_tagihan" class="form-label">Jumlah Tagihan</label>
                            <input type="number" class="form-control" name="jumlah_tagihan" id="edit_jumlah_tagihan" required 
                                   min="0" step="0.01">
                        </div>
                        <div class="mb-3">
                            <label for="edit_status_bayar" class="form-label">Status Bayar</label>
                            <select class="form-select" name="status_bayar" id="edit_status_bayar" required>
                                <option value="belum_bayar">Belum Bayar</option>
                                <option value="sudah_bayar">Sudah Bayar</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_tanggal_jatuh_tempo" class="form-label">Tanggal Jatuh Tempo</label>
                            <input type="date" class="form-control" name="tanggal_jatuh_tempo" id="edit_tanggal_jatuh_tempo" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_tunggakan" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Form -->
    <form method="POST" id="deleteForm" style="display: none;">
        <input type="hidden" name="id_tunggakan" id="delete_id_tunggakan">
        <input type="hidden" name="delete_tunggakan" value="1">
    </form>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        <?php if ($user_role == 'admin'): ?>
        // Edit function
        function editTunggapan(data) {
            document.getElementById('edit_id_tunggakan').value = data.id_tunggakan;
            document.getElementById('edit_bulan_tagihan').value = data.bulan_tagihan;
            document.getElementById('edit_jumlah_tagihan').value = data.jumlah_tagihan;
            document.getElementById('edit_status_bayar').value = data.status_bayar;
            document.getElementById('edit_tanggal_jatuh_tempo').value = data.tanggal_jatuh_tempo;
            
            new bootstrap.Modal(document.getElementById('editModal')).show();
        }

        // Delete function
        function deleteTunggakan(id) {
            if (confirm('Apakah Anda yakin ingin menghapus tunggakan ini?')) {
                document.getElementById('delete_id_tunggakan').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
        <?php endif; ?>

        // Auto refresh setiap 30 detik untuk update status
        setTimeout(function() {
            window.location.reload();
        }, 30000);
    </script>
</body>
</html>