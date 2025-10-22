<?php
session_start();
require_once '../koneksi.php';

// Cek login dan role
if (!is_logged_in() || get_user_role() != 'admin') {
    header('Location: ../index.php');
    exit();
}

// Ambil ID pengaduan
if (!isset($_GET['id'])) {
    header('Location: pengaduan_list.php');
    exit();
}

$id_pengaduan = clean_input($_GET['id']);
$id_admin = $_SESSION['user_id'];

// Ambil data pengaduan
$query_pengaduan = "SELECT p.*, u.nama, u.email, u.no_hp, u.alamat 
                    FROM pengaduan p 
                    JOIN users u ON p.id_user = u.id_user 
                    WHERE p.id_pengaduan = $id_pengaduan";
$result_pengaduan = mysqli_query($conn, $query_pengaduan);

if (mysqli_num_rows($result_pengaduan) == 0) {
    header('Location: pengaduan_list.php');
    exit();
}

$pengaduan = mysqli_fetch_assoc($result_pengaduan);

// Proses tambah tanggapan
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $isi_tanggapan = clean_input($_POST['isi_tanggapan']);
    
    if (!empty($isi_tanggapan)) {
        $query_tanggapan = "INSERT INTO tanggapan (id_pengaduan, id_admin, isi_tanggapan) 
                           VALUES ('$id_pengaduan', '$id_admin', '$isi_tanggapan')";
        
        if (mysqli_query($conn, $query_tanggapan)) {
            // Update status pengaduan menjadi 'proses' jika masih 'baru'
            if ($pengaduan['status'] == 'baru') {
                mysqli_query($conn, "UPDATE pengaduan SET status = 'proses' WHERE id_pengaduan = $id_pengaduan");
            }
            $success = "Tanggapan berhasil dikirim!";
        } else {
            $error = "Terjadi kesalahan. Silakan coba lagi.";
        }
    } else {
        $error = "Isi tanggapan tidak boleh kosong!";
    }
}

// Ambil riwayat tanggapan
$query_tanggapan = "SELECT t.*, u.nama as nama_admin 
                    FROM tanggapan t 
                    JOIN users u ON t.id_admin = u.id_user 
                    WHERE t.id_pengaduan = $id_pengaduan 
                    ORDER BY t.tanggal_tanggapan DESC";
$result_tanggapan = mysqli_query($conn, $query_tanggapan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tanggapan Pengaduan - PDAM Tirta Musi</title>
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
        .complaint-detail {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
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
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: white;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 20px;
        }
        .response-card {
            background: white;
            border-left: 4px solid #00b4d8;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .response-card.admin {
            border-left-color: #0077b6;
            background: rgba(0, 119, 182, 0.05);
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            font-size: 14px;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #00b4d8;
            box-shadow: 0 0 0 0.2rem rgba(0, 180, 216, 0.25);
        }
        .btn-submit {
            background: linear-gradient(135deg, #00b4d8 0%, #0077b6 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 180, 216, 0.3);
        }
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 12px;
        }
        .alert {
            border-radius: 10px;
            border: none;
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
                <a class="nav-link" href="../admin_dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a class="nav-link active" href="pengaduan_list.php">
                    <i class="fas fa-comments"></i>
                    <span>Pengaduan</span>
                </a>
                <a class="nav-link" href="tunggakan.php">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Tunggakan</span>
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
                    <h4 class="mb-0">Tanggapan Pengaduan</h4>
                    <small class="text-muted">ID: #<?php echo $pengaduan['id_pengaduan']; ?></small>
                </div>
                <div>
                    <a href="pengaduan_list.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </div>
        </div>

        <!-- Success/Error Message -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- User Info -->
        <div class="content-card">
            <h5><i class="fas fa-user me-2"></i>Informasi Pelanggan</h5>
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($pengaduan['nama'], 0, 1)); ?>
                </div>
                <div class="flex-grow-1">
                    <h6 class="mb-1"><?php echo $pengaduan['nama']; ?></h6>
                    <p class="mb-1"><i class="fas fa-envelope me-2"></i><?php echo $pengaduan['email']; ?></p>
                    <p class="mb-1"><i class="fas fa-phone me-2"></i><?php echo $pengaduan['no_hp']; ?></p>
                    <p class="mb-0"><i class="fas fa-map-marker-alt me-2"></i><?php echo $pengaduan['alamat']; ?></p>
                </div>
                <div>
                    <?php
                    $status_class = '';
                    switch($pengaduan['status']) {
                        case 'baru': $status_class = 'bg-danger'; break;
                        case 'proses': $status_class = 'bg-warning'; break;
                        case 'selesai': $status_class = 'bg-success'; break;
                    }
                    ?>
                    <span class="badge <?php echo $status_class; ?> fs-6">
                        <?php echo ucfirst($pengaduan['status']); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Complaint Detail -->
        <div class="content-card">
            <h5><i class="fas fa-info-circle me-2"></i>Detail Pengaduan</h5>
            <div class="complaint-detail">
                <h6><?php echo $pengaduan['judul_pengaduan']; ?></h6>
                <p class="mb-2"><?php echo nl2br($pengaduan['isi_pengaduan']); ?></p>
                
                <?php if (!empty($pengaduan['foto'])): ?>
                    <p class="mb-2"><strong>Foto:</strong></p>
                    <img src="../<?php echo $pengaduan['foto']; ?>" 
                         class="complaint-image" 
                         alt="Foto Pengaduan"
                         onclick="showImageModal('../<?php echo $pengaduan['foto']; ?>')">
                <?php endif; ?>
                
                <p class="mb-0 text-muted">
                    <i class="fas fa-clock me-1"></i>
                    <?php echo format_tanggal($pengaduan['tanggal_pengaduan']); ?>
                </p>
            </div>
        </div>

        <!-- Response History -->
        <div class="content-card">
            <h5><i class="fas fa-history me-2"></i>Riwayat Tanggapan</h5>
            <?php if (mysqli_num_rows($result_tanggapan) > 0): ?>
                <?php while ($tanggapan = mysqli_fetch_assoc($result_tanggapan)): ?>
                    <div class="response-card admin">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <strong><?php echo $tanggapan['nama_admin']; ?></strong>
                                <small class="text-muted ms-2">(Admin)</small>
                            </div>
                            <small class="text-muted">
                                <?php echo format_tanggal($tanggapan['tanggal_tanggapan']); ?>
                            </small>
                        </div>
                        <p class="mb-0"><?php echo nl2br($tanggapan['isi_tanggapan']); ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-2x mb-2"></i>
                    <p>Belum ada tanggapan</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Add Response -->
        <?php if ($pengaduan['status'] != 'selesai'): ?>
            <div class="content-card">
                <h5><i class="fas fa-reply me-2"></i>Buat Tanggapan</h5>
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="isi_tanggapan" class="form-label">Isi Tanggapan</label>
                        <textarea class="form-control" id="isi_tanggapan" name="isi_tanggapan" 
                                  rows="5" required placeholder="Ketik tanggapan Anda..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Template Cepat:</label>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" 
                                    onclick="setTemplate('Terima kasih atas laporannya. Tim kami akan segera melakukan pengecekan ke lokasi.')">
                                <i class="fas fa-check me-1"></i>Proses Peninjauan
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" 
                                    onclick="setTemplate('Sudah kami perbaiki. Mohon konfirmasi kembali jika air sudah normal kembali.')">
                                <i class="fas fa-wrench me-1"></i>Sudah Diperbaiki
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" 
                                    onclick="setTemplate('Mohon maaf atas ketidaknyamanannya. Masalah sedang dalam proses perbaikan.')">
                                <i class="fas fa-clock me-1"></i>Sedang Diproses
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" 
                                    onclick="setTemplate('Terima kasih, pengaduan telah kami selesaikan.')">
                                <i class="fas fa-check-circle me-1"></i>Selesai
                            </button>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <button type="button" class="btn btn-outline-secondary" onclick="updateStatusToSelesai()">
                            <i class="fas fa-check-double me-2"></i>Tandai Selesai
                        </button>
                        <button type="submit" class="btn btn-primary btn-submit">
                            <i class="fas fa-paper-plane me-2"></i>Kirim Tanggapan
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="content-card">
                <div class="alert alert-success text-center">
                    <i class="fas fa-check-circle fa-2x mb-2"></i>
                    <h6>Pengaduan Selesai</h6>
                    <p class="mb-0">Pengaduan ini telah ditandai sebagai selesai.</p>
                </div>
                <div class="text-center">
                    <button type="button" class="btn btn-warning" onclick="updateStatusToProses()">
                        <i class="fas fa-undo me-2"></i>Buka Kembali
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>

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
        // Template functionality
        function setTemplate(text) {
            document.getElementById('isi_tanggapan').value = text;
        }

        // Show image modal
        function showImageModal(src) {
            document.getElementById('modalImage').src = src;
            new bootstrap.Modal(document.getElementById('imageModal')).show();
        }

        // Update status functions
        function updateStatusToSelesai() {
            if (confirm('Apakah Anda yakin ingin menandai pengaduan ini sebagai selesai?')) {
                window.location.href = 'update_status.php?id=<?php echo $id_pengaduan; ?>&status=selesai';
            }
        }

        function updateStatusToProses() {
            if (confirm('Apakah Anda yakin ingin membuka kembali pengaduan ini?')) {
                window.location.href = 'update_status.php?id=<?php echo $id_pengaduan; ?>&status=proses';
            }
        }

        // Auto scroll to bottom on new response
        <?php if (isset($success)): ?>
            window.scrollTo({
                top: document.body.scrollHeight,
                behavior: 'smooth'
            });
        <?php endif; ?>
    </script>
</body>
</html>