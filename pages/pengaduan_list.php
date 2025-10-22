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

// Query berdasarkan role
if ($user_role == 'admin') {
    $query = "SELECT p.*, u.nama, u.email, u.no_hp 
              FROM pengaduan p 
              JOIN users u ON p.id_user = u.id_user 
              ORDER BY p.tanggal_pengaduan DESC";
} else {
    $query = "SELECT * FROM pengaduan WHERE id_user = $user_id ORDER BY tanggal_pengaduan DESC";
}

$result = mysqli_query($conn, $query);

// Handle status update (admin only)
if ($user_role == 'admin' && isset($_POST['update_status'])) {
    $id_pengaduan = clean_input($_POST['id_pengaduan']);
    $status = clean_input($_POST['status']);
    
    $update_query = "UPDATE pengaduan SET status = '$status' WHERE id_pengaduan = $id_pengaduan";
    if (mysqli_query($conn, $update_query)) {
        $success = "Status pengaduan berhasil diperbarui!";
        // Refresh page
        echo "<script>window.location.reload();</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pengaduan - PDAM Tirta Musi</title>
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
        .complaint-detail {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }
        .complaint-image {
            max-width: 300px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .complaint-image:hover {
            transform: scale(1.05);
        }
        .modal-body img {
            max-width: 100%;
            border-radius: 10px;
        }
        .search-box {
            background: white;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .form-control {
            border-radius: 8px;
            border: 2px solid #e9ecef;
        }
        .form-control:focus {
            border-color: #00b4d8;
            box-shadow: 0 0 0 0.2rem rgba(0, 180, 216, 0.25);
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
                <?php if ($user_role == 'admin'): ?>
                    <a class="nav-link active" href="pengaduan_list.php">
                        <i class="fas fa-comments"></i>
                        <span>Pengaduan</span>
                    </a>
                <?php else: ?>
                    <a class="nav-link" href="pengaduan_tambah.php">
                        <i class="fas fa-plus-circle"></i>
                        <span>Buat Pengaduan</span>
                    </a>
                    <a class="nav-link active" href="pengaduan_list.php">
                        <i class="fas fa-list"></i>
                        <span>Riwayat Pengaduan</span>
                    </a>
                <?php endif; ?>
                <a class="nav-link" href="tunggakan.php">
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
                        <?php echo $user_role == 'admin' ? 'Daftar Pengaduan' : 'Riwayat Pengaduan Saya'; ?>
                    </h4>
                    <small class="text-muted">
                        Total <?php echo mysqli_num_rows($result); ?> pengaduan
                    </small>
                </div>
                <div>
                    <?php if ($user_role == 'pelanggan'): ?>
                        <a href="pengaduan_tambah.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Buat Pengaduan Baru
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Search and Filter -->
        <div class="search-box">
            <div class="row">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" class="form-control" id="searchInput" placeholder="Cari pengaduan...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="statusFilter">
                        <option value="">Semua Status</option>
                        <option value="baru">Baru</option>
                        <option value="proses">Proses</option>
                        <option value="selesai">Selesai</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="sortBy">
                        <option value="tanggal_desc">Terbaru</option>
                        <option value="tanggal_asc">Terlama</option>
                        <option value="judul">Judul (A-Z)</option>
                    </select>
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

        <div class="content-card">
            <div class="table-responsive">
                <table class="table table-hover" id="pengaduanTable">
                    <thead>
                        <tr>
                            <?php if ($user_role == 'admin'): ?>
                                <th>Pelanggan</th>
                            <?php endif; ?>
                            <th>Judul</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>
                            <?php while ($pengaduan = mysqli_fetch_assoc($result)): ?>
                            <tr id="row-<?php echo $pengaduan['id_pengaduan']; ?>">
                                <?php if ($user_role == 'admin'): ?>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar me-2" style="width: 35px; height: 35px; font-size: 12px;">
                                                <?php echo strtoupper(substr($pengaduan['nama'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold"><?php echo $pengaduan['nama']; ?></div>
                                                <small class="text-muted"><?php echo $pengaduan['email']; ?></small>
                                                <div><small class="text-muted"><?php echo $pengaduan['no_hp']; ?></small></div>
                                            </div>
                                        </div>
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <div class="fw-bold"><?php echo $pengaduan['judul_pengaduan']; ?></div>
                                    <small class="text-muted">
                                        <?php echo substr($pengaduan['isi_pengaduan'], 0, 50); ?>...
                                    </small>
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
                                    <button class="btn btn-sm btn-info btn-action" onclick="showDetail(<?php echo $pengaduan['id_pengaduan']; ?>)">
                                        <i class="fas fa-eye me-1"></i>Detail
                                    </button>
                                    <?php if ($user_role == 'admin'): ?>
                                        <button class="btn btn-sm btn-warning btn-action" onclick="updateStatus(<?php echo $pengaduan['id_pengaduan']; ?>, '<?php echo $pengaduan['status']; ?>')">
                                            <i class="fas fa-edit me-1"></i>Status
                                        </button>
                                        <a href="tanggapan_admin.php?id=<?php echo $pengaduan['id_pengaduan']; ?>" 
                                           class="btn btn-sm btn-primary btn-action">
                                            <i class="fas fa-reply me-1"></i>Tanggapi
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            
                            <!-- Hidden detail row -->
                            <tr id="detail-<?php echo $pengaduan['id_pengaduan']; ?>" style="display: none;">
                                <td colspan="<?php echo $user_role == 'admin' ? '5' : '4'; ?>">
                                    <div class="complaint-detail">
                                        <h6><i class="fas fa-info-circle me-2"></i>Detail Pengaduan</h6>
                                        <p><strong>Judul:</strong> <?php echo $pengaduan['judul_pengaduan']; ?></p>
                                        <p><strong>Isi Pengaduan:</strong></p>
                                        <p><?php echo nl2br($pengaduan['isi_pengaduan']); ?></p>
                                        
                                        <?php if (!empty($pengaduan['foto'])): ?>
                                            <p><strong>Foto:</strong></p>
                                            <img src="../<?php echo $pengaduan['foto']; ?>" 
                                                 class="complaint-image" 
                                                 alt="Foto Pengaduan"
                                                 onclick="showImageModal('../<?php echo $pengaduan['foto']; ?>')">
                                        <?php endif; ?>
                                        
                                        <p><strong>Tanggal:</strong> <?php echo format_tanggal($pengaduan['tanggal_pengaduan']); ?></p>
                                        <p><strong>Status:</strong> 
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst($pengaduan['status']); ?>
                                            </span>
                                        </p>
                                        
                                        <!-- Show tanggapan if exists -->
                                        <?php
                                        $query_tanggapan = "SELECT t.*, u.nama as nama_admin 
                                                           FROM tanggapan t 
                                                           JOIN users u ON t.id_admin = u.id_user 
                                                           WHERE t.id_pengaduan = " . $pengaduan['id_pengaduan'] . " 
                                                           ORDER BY t.tanggal_tanggapan DESC";
                                        $result_tanggapan = mysqli_query($conn, $query_tanggapan);
                                        
                                        if (mysqli_num_rows($result_tanggapan) > 0):
                                        ?>
                                            <h6 class="mt-3"><i class="fas fa-reply me-2"></i>Tanggapan Admin</h6>
                                            <?php while ($tanggapan = mysqli_fetch_assoc($result_tanggapan)): ?>
                                                <div class="alert alert-info">
                                                    <strong><?php echo $tanggapan['nama_admin']; ?></strong>
                                                    <small class="text-muted">(<?php echo format_tanggal($tanggapan['tanggal_tanggapan']); ?>)</small>
                                                    <p class="mb-0 mt-2"><?php echo nl2br($tanggapan['isi_tanggapan']); ?></p>
                                                </div>
                                            <?php endwhile; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo $user_role == 'admin' ? '5' : '4'; ?>" class="text-center text-muted">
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

    <!-- Update Status Modal (Admin Only) -->
    <?php if ($user_role == 'admin'): ?>
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Status Pengaduan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id_pengaduan" id="modalIdPengaduan">
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" name="status" id="modalStatus" required>
                                <option value="baru">Baru</option>
                                <option value="proses">Proses</option>
                                <option value="selesai">Selesai</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="update_status" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Foto Pengaduan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImage" src="" alt="Foto Pengaduan" class="img-fluid">
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show/hide detail
        function showDetail(id) {
            const detailRow = document.getElementById('detail-' + id);
            if (detailRow.style.display === 'none') {
                detailRow.style.display = 'table-row';
            } else {
                detailRow.style.display = 'none';
            }
        }

        // Update status (admin only)
        function updateStatus(id, currentStatus) {
            document.getElementById('modalIdPengaduan').value = id;
            document.getElementById('modalStatus').value = currentStatus;
            new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
        }

        // Show image modal
        function showImageModal(src) {
            document.getElementById('modalImage').src = src;
            new bootstrap.Modal(document.getElementById('imageModal')).show();
        }

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            filterTable();
        });

        document.getElementById('statusFilter').addEventListener('change', function() {
            filterTable();
        });

        document.getElementById('sortBy').addEventListener('change', function() {
            sortTable();
        });

        function filterTable() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value;
            const rows = document.querySelectorAll('#pengaduanTable tbody tr[id^="row-"]');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                const statusBadge = row.querySelector('.badge');
                const status = statusBadge ? statusBadge.textContent.toLowerCase() : '';

                const matchesSearch = text.includes(searchInput);
                const matchesStatus = !statusFilter || status === statusFilter.toLowerCase();

                if (matchesSearch && matchesStatus) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function sortTable() {
            const sortBy = document.getElementById('sortBy').value;
            const tbody = document.querySelector('#pengaduanTable tbody');
            const rows = Array.from(tbody.querySelectorAll('tr[id^="row-"]'));

            rows.sort((a, b) => {
                let aValue, bValue;

                switch(sortBy) {
                    case 'tanggal_desc':
                        aValue = new Date(a.querySelector('td:nth-child(' + (<?php echo $user_role == 'admin' ? '4' : '3'; ?>) + ')').textContent);
                        bValue = new Date(b.querySelector('td:nth-child(' + (<?php echo $user_role == 'admin' ? '4' : '3'; ?>) + ')').textContent);
                        return bValue - aValue;
                    case 'tanggal_asc':
                        aValue = new Date(a.querySelector('td:nth-child(' + (<?php echo $user_role == 'admin' ? '4' : '3'; ?>) + ')').textContent);
                        bValue = new Date(b.querySelector('td:nth-child(' + (<?php echo $user_role == 'admin' ? '4' : '3'; ?>) + ')').textContent);
                        return aValue - bValue;
                    case 'judul':
                        aValue = a.querySelector('td:nth-child(' + (<?php echo $user_role == 'admin' ? '3' : '2'; ?>) + ')').textContent.trim();
                        bValue = b.querySelector('td:nth-child(' + (<?php echo $user_role == 'admin' ? '3' : '2'; ?>) + ')').textContent.trim();
                        return aValue.localeCompare(bValue);
                    default:
                        return 0;
                }
            });

            rows.forEach(row => tbody.appendChild(row));
        }
    </script>
</body>
</html>