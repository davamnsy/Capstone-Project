<?php
session_start();
require_once '../koneksi.php';

// Cek login dan role
if (!is_logged_in()) {
    header('Location: ../index.php');
    exit();
}

// Proses tambah pengaduan
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $judul = clean_input($_POST['judul_pengaduan']);
    $isi = clean_input($_POST['isi_pengaduan']);
    $user_id = $_SESSION['user_id'];
    
    // Validasi
    $errors = [];
    
    if (empty($judul) || empty($isi)) {
        $errors[] = "Judul dan isi pengaduan harus diisi!";
    }
    
    // Handle upload foto
    $foto = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($_FILES['foto']['type'], $allowed_types)) {
            $errors[] = "Format foto tidak didukung! Gunakan JPG, PNG, atau GIF.";
        } elseif ($_FILES['foto']['size'] > $max_size) {
            $errors[] = "Ukuran foto maksimal 2MB!";
        } else {
            $upload_dir = '../assets/images/pengaduan/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $file_name = 'pengaduan_' . time() . '_' . $user_id . '.' . $file_extension;
            $upload_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                $foto = 'assets/images/pengaduan/' . $file_name;
            } else {
                $errors[] = "Gagal mengupload foto!";
            }
        }
    }
    
    if (empty($errors)) {
        $query = "INSERT INTO pengaduan (id_user, judul_pengaduan, isi_pengaduan, foto) 
                  VALUES ('$user_id', '$judul', '$isi', '$foto')";
        
        if (mysqli_query($conn, $query)) {
            $success = "Pengaduan berhasil dikirim! Kami akan segera menindaklanjuti.";
        } else {
            $errors[] = "Terjadi kesalahan. Silakan coba lagi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pengaduan - PDAM Tirta Musi</title>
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
        .form-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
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
        .alert {
            border-radius: 10px;
            border: none;
        }
        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
        }
        .quick-template {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .template-btn {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 10px 15px;
            margin: 5px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 13px;
        }
        .template-btn:hover {
            background: #00b4d8;
            color: white;
            border-color: #00b4d8;
        }
        .file-upload {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
        }
        .file-upload:hover {
            border-color: #00b4d8;
            background: rgba(0, 180, 216, 0.05);
        }
        .file-upload.dragover {
            border-color: #00b4d8;
            background: rgba(0, 180, 216, 0.1);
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
                <a class="nav-link" href="../pelanggan_dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a class="nav-link active" href="pengaduan_tambah.php">
                    <i class="fas fa-plus-circle"></i>
                    <span>Buat Pengaduan</span>
                </a>
                <a class="nav-link" href="pengaduan_list.php">
                    <i class="fas fa-list"></i>
                    <span>Riwayat Pengaduan</span>
                </a>
                <a class="nav-link" href="tunggakan.php">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Tagihan Saya</span>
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
                    <h4 class="mb-0">Buat Pengaduan Baru</h4>
                    <small class="text-muted">Laporkan masalah air Anda</small>
                </div>
                <div>
                    <a href="../pelanggan_dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </div>
        </div>

        <div class="form-container">
            <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <div class="text-center mt-3">
                    <a href="../pelanggan_dashboard.php" class="btn btn-primary">Kembali ke Dashboard</a>
                </div>
            <?php else: ?>
                <?php if (isset($errors) && !empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data" id="formPengaduan">
                    <div class="quick-template">
                        <h6 class="mb-3"><i class="fas fa-lightbulb me-2"></i>Template Cepat</h6>
                        <div class="d-flex flex-wrap">
                            <button type="button" class="template-btn" onclick="setTemplate('Air Tidak Mengalir', 'Sudah beberapa hari air tidak mengalir ke rumah saya. Mohon segera ditindaklanjuti.')">
                                <i class="fas fa-tint-slash me-1"></i>Air Tidak Mengalir
                            </button>
                            <button type="button" class="template-btn" onclick="setTemplate('Air Keruh', 'Air yang keluar dari keran berwarna keruh dan tidak jernih.')">
                                <i class="fas fa-water me-1"></i>Air Keruh
                            </button>
                            <button type="button" class="template-btn" onclick="setTemplate('Air Berbau', 'Air dari keran memiliki bau yang tidak sedap.')">
                                <i class="fas fa-smell me-1"></i>Air Berbau
                            </button>
                            <button type="button" class="template-btn" onclick="setTemplate('Bocor Pipa', 'Ada pipa yang bocor di dekat rumah saya.')">
                                <i class="fas fa-wrench me-1"></i>Bocor Pipa
                            </button>
                            <button type="button" class="template-btn" onclick="setTemplate('Tekanan Air Rendah', 'Tekanan air sangat rendah, sulit untuk aktivitas sehari-hari.')">
                                <i class="fas fa-compress me-1"></i>Tekanan Rendah
                            </button>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label for="judul_pengaduan" class="form-label">
                                    <i class="fas fa-heading me-2"></i>Judul Pengaduan
                                </label>
                                <input type="text" class="form-control" id="judul_pengaduan" name="judul_pengaduan" required 
                                       placeholder="Contoh: Air tidak mengalir" value="<?php echo isset($_POST['judul_pengaduan']) ? $_POST['judul_pengaduan'] : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="isi_pengaduan" class="form-label">
                            <i class="fas fa-align-left me-2"></i>Detail Pengaduan
                        </label>
                        <textarea class="form-control" id="isi_pengaduan" name="isi_pengaduan" required 
                                  rows="6" placeholder="Jelaskan masalah yang Anda alami secara detail..."><?php echo isset($_POST['isi_pengaduan']) ? $_POST['isi_pengaduan'] : ''; ?></textarea>
                        <small class="text-muted">Minimal 20 karakter</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-camera me-2"></i>Foto (Opsional)
                        </label>
                        <div class="file-upload" id="fileUpload">
                            <input type="file" id="foto" name="foto" accept="image/*" style="display: none;">
                            <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                            <p class="mb-2">Klik atau drag & drop foto di sini</p>
                            <small class="text-muted">Maksimal 2MB, format: JPG, PNG, GIF</small>
                        </div>
                        <div id="previewContainer" class="mt-3" style="display: none;">
                            <img id="imagePreview" class="img-thumbnail" style="max-width: 200px;">
                            <button type="button" class="btn btn-sm btn-danger ms-2" onclick="removeImage()">
                                <i class="fas fa-trash"></i> Hapus
                            </button>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Catatan:</strong> Pengaduan Anda akan segera kami proses. Estimasi waktu penanganan 1-3 hari kerja.
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="../pelanggan_dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-2"></i>Batal
                        </a>
                        <button type="submit" class="btn btn-primary btn-submit">
                            <i class="fas fa-paper-plane me-2"></i>Kirim Pengaduan
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Template functionality
        function setTemplate(judul, isi) {
            document.getElementById('judul_pengaduan').value = judul;
            document.getElementById('isi_pengaduan').value = isi;
        }

        // File upload functionality
        const fileUpload = document.getElementById('fileUpload');
        const fileInput = document.getElementById('foto');
        const previewContainer = document.getElementById('previewContainer');
        const imagePreview = document.getElementById('imagePreview');

        fileUpload.addEventListener('click', () => {
            fileInput.click();
        });

        fileUpload.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileUpload.classList.add('dragover');
        });

        fileUpload.addEventListener('dragleave', () => {
            fileUpload.classList.remove('dragover');
        });

        fileUpload.addEventListener('drop', (e) => {
            e.preventDefault();
            fileUpload.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileSelect(files[0]);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileSelect(e.target.files[0]);
            }
        });

        function handleFileSelect(file) {
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                alert('Format file tidak didukung! Gunakan JPG, PNG, atau GIF.');
                return;
            }

            // Validate file size (2MB)
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran file maksimal 2MB!');
                return;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = (e) => {
                imagePreview.src = e.target.result;
                previewContainer.style.display = 'block';
                fileUpload.style.display = 'none';
            };
            reader.readAsDataURL(file);
        }

        function removeImage() {
            fileInput.value = '';
            imagePreview.src = '';
            previewContainer.style.display = 'none';
            fileUpload.style.display = 'block';
        }

        // Form validation
        document.getElementById('formPengaduan').addEventListener('submit', function(e) {
            const isi = document.getElementById('isi_pengaduan').value;
            if (isi.length < 20) {
                e.preventDefault();
                alert('Detail pengaduan minimal 20 karakter!');
            }
        });
    </script>
</body>
</html>