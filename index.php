<?php
session_start();

// Koneksi Database 
$conn = new mysqli('localhost', 'root', '', 'peminjaman_alat1');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// ============================================
// PROSES LOGIN & LOGOUT
// ============================================

// Login
if (isset($_POST['login'])) {
    $u = $conn->real_escape_string($_POST['username']);
    $p = md5($_POST['password']);
    $result = $conn->query("SELECT * FROM users WHERE username='$u' AND password='$p'");
    
    if ($result && $result->num_rows > 0) {
        $_SESSION['user'] = $result->fetch_assoc();
        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau Password salah!";
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// ============================================
// CEK SESSION & AMBIL DATA USER
// ============================================

if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    $user_id = $_SESSION['user']['id_user'];
    $username = $_SESSION['user']['username']; // Tidak ada kolom nama, pakai username
    $page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

    // ============================================
    // ADMIN CRUD OPERATIONS
    // ============================================
    
    // Simpan/Update User
    if ($role == 'admin' && isset($_POST['simpan_user'])) {
        $username_input = $conn->real_escape_string($_POST['username']);
        $role_user = $_POST['role'];
        $id = $_POST['id'];
        
        if ($id == '') {
            $pass = md5($_POST['password']);
            $conn->query("INSERT INTO users (username, password, role) 
                         VALUES ('$username_input', '$pass', '$role_user')");
        } else {
            if (!empty($_POST['password'])) {
                $pass = md5($_POST['password']);
                $conn->query("UPDATE users SET username='$username_input', 
                             password='$pass', role='$role_user' WHERE id_user='$id'");
            } else {
                $conn->query("UPDATE users SET username='$username_input', 
                             role='$role_user' WHERE id_user='$id'");
            }
        }
        header("Location: ?page=user");
        exit;
    }

    // Hapus User
    if ($role == 'admin' && isset($_GET['hapus_user'])) {
        $id = (int)$_GET['hapus_user'];
        if ($id != $user_id) {
            $conn->query("DELETE FROM users WHERE id_user=$id");
        }
        header("Location: ?page=user");
        exit;
    }

    // Simpan/Update Kategori - NAMA TABEL: ketegori (typo di database)
    if ($role == 'admin' && isset($_POST['simpan_kategori'])) {
        $nama = $conn->real_escape_string($_POST['nama']);
        $id = $_POST['id'];
        
        if ($id == '') {
            $conn->query("INSERT INTO ketegori (nama_kategori) VALUES ('$nama')");
        } else {
            $conn->query("UPDATE ketegori SET nama_kategori='$nama' WHERE id_kategori=$id");
        }
        header("Location: ?page=kategori");
        exit;
    }

    // Hapus Kategori
    if ($role == 'admin' && isset($_GET['hapus_kategori'])) {
        $id = (int)$_GET['hapus_kategori'];
        $conn->query("DELETE FROM ketegori WHERE id_kategori=$id");
        header("Location: ?page=kategori");
        exit;
    }

    // Simpan/Update Alat
    if ($role == 'admin' && isset($_POST['simpan_alat'])) {
        $nama = $conn->real_escape_string($_POST['nama']);
        $kategori = (int)$_POST['id_kategori'];
        $stok = (int)$_POST['stok'];
        $id = $_POST['id'];
        
        if ($id == '') {
            $conn->query("INSERT INTO alat (nama_alat, id_kategori, stok) 
                         VALUES ('$nama', $kategori, $stok)");
        } else {
            $conn->query("UPDATE alat SET nama_alat='$nama', id_kategori=$kategori, 
                         stok=$stok WHERE id_alat=$id");
        }
        header("Location: ?page=alat");
        exit;
    }

    // Hapus Alat
    if ($role == 'admin' && isset($_GET['hapus_alat'])) {
        $id = (int)$_GET['hapus_alat'];
        $conn->query("DELETE FROM alat WHERE id_alat=$id");
        header("Location: ?page=alat");
        exit;
    }

    // ============================================
    // PETUGAS OPERATIONS - NAMA TABEL: pemijaman 
    // STATUS: pending, disetujui, dikembalikan
    // ============================================
    
    // Setujui Peminjaman
    if ($role == 'petugas' && isset($_GET['setuju'])) {
        $id_pinjam = (int)$_GET['setuju'];
        
        // Update status dan set tanggal kembali (+3 hari)
        $conn->query("UPDATE pemijaman SET status='disetujui', 
                     tgl_kembali=DATE_ADD(CURDATE(), INTERVAL 3 DAY) 
                     WHERE id_pinjam=$id_pinjam");
        
        header("Location: ?page=pinjam");
        exit;
    }

    // Proses Pengembalian
    if ($role == 'petugas' && isset($_GET['kembali'])) {
        $id_pinjam = (int)$_GET['kembali'];
        
        // Hitung denda: Rp 2.000 per hari terlambat
        $q = $conn->query("SELECT DATEDIFF(CURDATE(), tgl_kembali) as terlambat 
                          FROM pemijaman WHERE id_pinjam=$id_pinjam")->fetch_assoc();
        $denda = ($q['terlambat'] > 0) ? $q['terlambat'] * 2.000 : 0;
        
        $conn->query("UPDATE pemijaman SET status='dikembalikan', 
                     denda=$denda, tgl_kembali=CURDATE() 
                     WHERE id_pinjam=$id_pinjam");
        
        header("Location: ?page=kembali");
        exit;
    }

    // ============================================
    // PEMINJAM OPERATIONS
    // ============================================
    
    // Ajukan Peminjaman
    if ($role == 'peminjam' && isset($_POST['pinjam'])) {
        $id_alat = (int)$_POST['id_alat'];
        $tgl_pinjam = $conn->real_escape_string($_POST['tgl_pinjam']);
        
        $conn->query("INSERT INTO pemijaman (id_user, id_alat, tgl_pinjam, status, denda) 
                     VALUES ($user_id, $id_alat, '$tgl_pinjam', 'pending', 0)");
        
        header("Location: ?page=riwayat");
        exit;
    }

    // TAMBAHAN: Peminjam kembalikan alat sendiri
    if ($role == 'peminjam' && isset($_GET['kembalikan'])) {
        $id_pinjam = (int)$_GET['kembalikan'];
        
        // Verifikasi kepemilikan peminjaman
        $cek = $conn->query("SELECT * FROM pemijaman WHERE id_pinjam=$id_pinjam AND id_user=$user_id AND status='disetujui'");
        if ($cek->num_rows > 0) {
            // Hitung denda
            $q = $conn->query("SELECT DATEDIFF(CURDATE(), tgl_kembali) as terlambat 
                              FROM pemijaman WHERE id_pinjam=$id_pinjam")->fetch_assoc();
            $denda = ($q['terlambat'] > 0) ? $q['terlambat'] * 2.000 : 0;
            
            $conn->query("UPDATE pemijaman SET status='dikembalikan', 
                         denda=$denda, tgl_kembali=CURDATE() 
                         WHERE id_pinjam=$id_pinjam");
        }
        
        header("Location: ?page=riwayat");
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Peminjaman Alat</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { background: #f0f2f5; }
        
        .login-container {
            width: 100%;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .login-box {
            width: 350px;
            background: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .login-box h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #333;
        }
        .login-box input {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .login-box button {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 10px;
            transition: background 0.3s;
        }
        .login-box button:hover { background: #5568d3; }
        .error {
            color: #e74c3c;
            font-size: 13px;
            text-align: center;
            margin-bottom: 10px;
            padding: 8px;
            background: #fdeaea;
            border-radius: 4px;
        }
        
        .container { display: flex; min-height: 100vh; }
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: #fff;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        .sidebar-header {
            padding: 20px;
            background: #1a252f;
            text-align: center;
            border-bottom: 1px solid #34495e;
        }
        .sidebar-header h3 { margin: 0; font-size: 20px; }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu a {
            display: block;
            padding: 12px 25px;
            color: #bdc3c7;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: #6495ED;
            color: #fff;
            border-left-color: #3498db;
        }
        .sidebar-footer {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 15px;
            background: #1a252f;
            font-size: 12px;
        }
        .sidebar-footer a { color: #e74c3c; text-decoration: none; }
        
        .content {
            margin-left: 250px;
            flex: 1;
            padding: 30px;
        }
        .page-header { margin-bottom: 25px; }
        .page-header h2 { color: #2c3e50; font-size: 28px; }
        
        .card {
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .card-header h3 { color: #2c3e50; font-size: 18px; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }
        .stat-card h4 { color: #7f8c8d; font-size: 14px; margin-bottom: 8px; }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #2c3e50; }
        .stat-card.success { border-left-color: #27ae60; }
        .stat-card.warning { border-left-color: #f39c12; }
        .stat-card.danger { border-left-color: #e74c3c; }
        
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        th {
            background: #34495e;
            color: #fff;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
        }
        tr:hover { background: #f8f9fa; }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 13px;
            transition: all 0.3s;
        }
        .btn-primary { background: #3498db; color: #fff; }
        .btn-primary:hover { background: #2980b9; }
        .btn-success { background: #27ae60; color: #fff; }
        .btn-success:hover { background: #229954; }
        .btn-danger { background: #e74c3c; color: #fff; }
        .btn-danger:hover { background: #c0392b; }
        .btn-warning { background: #f39c12; color: #fff; }
        .btn-warning:hover { background: #d68910; }
        .btn-secondary { background: #95a5a6; color: #fff; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-size: 13px;
            font-weight: 600;
        }
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .form-control:focus { outline: none; border-color: #3498db; }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-primary { background: #cce5ff; color: #004085; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-secondary { background: #e2e3e5; color: #383d41; }
        
        .mt-3 { margin-top: 15px; }
        .inline-form { display: flex; gap: 10px; align-items: center; }

        /*  Print styles untuk laporan */
        @media print {
            .sidebar, .no-print { display: none !important; }
            .content { margin-left: 0; padding: 20px; }
        }
    </style>
</head>
<body>

<?php if (!isset($_SESSION['user'])): ?>
<!-- ==================== LOGIN PAGE ==================== -->
<div class="login-container">
    <div class="login-box">
        <h2>🔧 Peminjaman Alat</h2>
        <?php if (isset($error)): ?>
            <div class="error"><?= $error ?></div>
        <?php endif; ?>
        <form method="POST" id="loginForm">
            <input type="text" name="username" placeholder="Username" required autofocus>
            
            <!-- Input password dengan tombol mata -->
            <div style="position:relative; margin:8px 0;">
                <input type="password" name="password" id="passwordInput" placeholder="Password" required style="width:100%; padding:12px 40px 12px 12px; border:1px solid #ddd; border-radius:5px; font-size:14px; box-sizing:border-box;">
                <span onclick="togglePassword()" id="toggleIcon" style="position:absolute; right:12px; top:50%; transform:translateY(-50%); cursor:pointer; font-size:20px; line-height:1; display:flex; align-items:center; justify-content:center; height:20px; width:20px;" title="Lihat password">
                    👁️
                </span>
            </div>
            
            <button type="submit" name="login">Masuk</button>
        </form>
        <p style="text-align:center; margin-top:15px; font-size:12px; color:#7f8c8d;">
        </p>
    </div>
</div>

<script>
function togglePassword() {
    var passwordInput = document.getElementById('passwordInput');
    var toggleIcon = document.getElementById('toggleIcon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.innerHTML = '🙈';
        toggleIcon.title = 'Sembunyikan password';
    } else {
        passwordInput.type = 'password';
        toggleIcon.innerHTML = '👁️';
        toggleIcon.title = 'Lihat password';
    }
}
</script>
<?php else: ?>
<!-- ==================== MAIN APP ==================== -->
<div class="container">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3> PinjamAlat</h3>
            <small style="color:#95a5a6;">Peminjaman Alat</small>
        </div>
        
        <div class="sidebar-menu">
            <?php if ($role == 'admin'): ?>
                <a href="?page=dashboard" class="<?= $page=='dashboard'?'active':'' ?>">Dashboard</a>
                <a href="?page=user" class="<?= $page=='user'?'active':'' ?>"> Kelola User</a>
                <a href="?page=kategori" class="<?= $page=='kategori'?'active':'' ?>"> Kategori</a>
                <a href="?page=alat" class="<?= $page=='alat'?'active':'' ?>">🔧 Kelola Alat</a>
                
            <?php elseif ($role == 'petugas'): ?>
                <a href="?page=dashboard" class="<?= $page=='dashboard'?'active':'' ?>"> Dashboard</a>
                <a href="?page=pinjam" class="<?= $page=='pinjam'?'active':'' ?>"> Persetujuan</a>
                <a href="?page=kembali" class="<?= $page=='kembali'?'active':'' ?>">↩️ Pengembalian</a>
                <!-- TAMBAHAN: Menu Laporan untuk Petugas -->
                <a href="?page=laporan" class="<?= $page=='laporan'?'active':'' ?>"> Laporan</a>
                
            <?php else: // peminjam ?>
                <a href="?page=dashboard" class="<?= $page=='dashboard'?'active':'' ?>"> Dashboard</a>
                <a href="?page=catalog" class="<?= $page=='catalog'?'active':'' ?>">Katalog Alat</a>
                <a href="?page=riwayat" class="<?= $page=='riwayat'?'active':'' ?>"> Riwayat Saya</a>
            <?php endif; ?>
        </div>
        
        <div class="sidebar-footer">
            <strong><?= htmlspecialchars($username) ?></strong><br>
            <small style="color:#95a5a6;"><?= ucfirst($role) ?></small><br>
            <a href="?logout=1" onclick="return confirm('Yakin logout?')">🚪 Logout</a>
        </div>
    </div>
    
    <!-- Content Area -->
    <div class="content">
        
        <?php
        // ==================== DASHBOARD ====================
        if ($page == 'dashboard'):
            $total_alat = $conn->query("SELECT COUNT(*) as c FROM alat")->fetch_assoc()['c'];
            // Hitung tersedia: stok - yang sedang dipinjam (status='disetujui')
            $dipinjam = $conn->query("SELECT COUNT(*) as c FROM pemijaman WHERE status='disetujui'")->fetch_assoc()['c'];
            $total_stok = $conn->query("SELECT SUM(stok) as c FROM alat")->fetch_assoc()['c'] ?? 0;
            $tersedia = $total_stok - $dipinjam;
            $pending = $conn->query("SELECT COUNT(*) as c FROM pemijaman WHERE status='pending'")->fetch_assoc()['c'];
        ?>
            <div class="page-header">
                <h2>Dashboard</h2>
                <p style="color:#7f8c8d;">Selamat datang, <?= htmlspecialchars($username) ?>!</p>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Total Alat</h4>
                    <div class="number"><?= $total_alat ?></div>
                </div>
                <div class="stat-card success">
                    <h4>Total Stok</h4>
                    <div class="number"><?= $total_stok ?></div>
                </div>
                <div class="stat-card warning">
                    <h4>Sedang Dipinjam</h4>
                    <div class="number"><?= $dipinjam ?></div>
                </div>
                <div class="stat-card danger">
                    <h4>Menunggu</h4>
                    <div class="number"><?= $pending ?></div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3> Aktivitas Terbaru</h3>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>Waktu</th><th>Peminjam</th><th>Alat</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q = $conn->query("SELECT p.*, u.username as peminjam, a.nama_alat 
                                              FROM pemijaman p 
                                              JOIN users u ON p.id_user=u.id_user 
                                              JOIN alat a ON p.id_alat=a.id_alat 
                                              ORDER BY p.id_pinjam DESC LIMIT 10");
                            while ($r = $q->fetch_assoc()): 
                                $badge = match($r['status']) {
                                    'pending' => 'badge-warning',
                                    'disetujui' => 'badge-primary',
                                    'dikembalikan' => 'badge-success',
                                    default => 'badge-secondary'
                                };
                            ?>
                            <tr>
                                <td><?= $r['tgl_pinjam'] ?></td>
                                <td><?= htmlspecialchars($r['peminjam']) ?></td>
                                <td><?= htmlspecialchars($r['nama_alat']) ?></td>
                                <td><span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        
        <?php 
        // ==================== ADMIN: USER ====================
        elseif ($page == 'user' && $role == 'admin'):
            $edit = isset($_GET['edit']) ? $conn->query("SELECT * FROM users WHERE id_user=".(int)$_GET['edit'])->fetch_assoc() : null;
        ?>
            <div class="page-header"><h2>Kelola User</h2></div>
            
            <div class="card">
                <div class="card-header"><h3><?= $edit ? 'Edit' : 'Tambah' ?> User</h3></div>
                <form method="POST">
                    <input type="hidden" name="id" value="<?= $edit['id_user'] ?? '' ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" value="<?= $edit['username'] ?? '' ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Password <?= $edit ? '(Kosongkan jika tidak diubah)' : '' ?></label>
                            <input type="password" name="password" class="form-control" <?= !$edit ? 'required' : '' ?>>
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role" class="form-control" required>
                                <option value="admin" <?= ($edit['role']??'')=='admin'?'selected':'' ?>>Admin</option>
                                <option value="petugas" <?= ($edit['role']??'')=='petugas'?'selected':'' ?>>Petugas</option>
                                <option value="peminjam" <?= ($edit['role']??'')=='peminjam'?'selected':'' ?>>Peminjam</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" name="simpan_user" class="btn btn-primary">Simpan</button>
                        <?php if ($edit): ?><a href="?page=user" class="btn btn-danger">Batal</a><?php endif; ?>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header"><h3>Daftar User</h3></div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php 
                            $q = $conn->query("SELECT * FROM users ORDER BY id_user DESC");
                            while ($r = $q->fetch_assoc()): 
                            ?>
                            <tr>
                                <td><?= $r['id_user'] ?></td>
                                <td><?= htmlspecialchars($r['username']) ?></td>
                                <td><span class="badge badge-primary"><?= ucfirst($r['role'] ?? 'N/A') ?></span></td>
                                <td>
                                    <a href="?page=user&edit=<?= $r['id_user'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <?php if ($r['id_user'] != $user_id): ?>
                                    <a href="?page=user&hapus_user=<?= $r['id_user'] ?>" onclick="return confirm('Hapus user ini?')" class="btn btn-danger btn-sm">Hapus</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        
        <?php 
        // ==================== ADMIN: KATEGORI ====================
        // NAMA TABEL: ketegori (typo di database Anda)
        elseif ($page == 'kategori' && $role == 'admin'):
            $edit = isset($_GET['edit']) ? $conn->query("SELECT * FROM ketegori WHERE id_kategori=".(int)$_GET['edit'])->fetch_assoc() : null;
        ?>
            <div class="page-header"><h2>Kelola Kategori</h2></div>
            
            <div class="card">
                <form method="POST" class="inline-form">
                    <input type="hidden" name="id" value="<?= $edit['id_kategori'] ?? '' ?>">
                    <input type="text" name="nama" class="form-control" placeholder="Nama Kategori" value="<?= $edit['nama_kategori'] ?? '' ?>" required style="flex:1;">
                    <button type="submit" name="simpan_kategori" class="btn btn-primary"><?= $edit ? 'Update' : 'Tambah' ?></button>
                    <?php if ($edit): ?><a href="?page=kategori" class="btn btn-danger">Batal</a><?php endif; ?>
                </form>
            </div>
            
            <div class="card">
                <table>
                    <thead><tr><th>ID</th><th>Nama Kategori</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php 
                        $q = $conn->query("SELECT * FROM ketegori");
                        while ($r = $q->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?= $r['id_kategori'] ?></td>
                            <td><?= htmlspecialchars($r['nama_kategori']) ?></td>
                            <td>
                                <a href="?page=kategori&edit=<?= $r['id_kategori'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                <a href="?page=kategori&hapus_kategori=<?= $r['id_kategori'] ?>" onclick="return confirm('Hapus?')" class="btn btn-danger btn-sm">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        
        <?php 
        // ==================== ADMIN: ALAT ====================
        elseif ($page == 'alat' && $role == 'admin'):
            $edit = isset($_GET['edit']) ? $conn->query("SELECT * FROM alat WHERE id_alat=".(int)$_GET['edit'])->fetch_assoc() : null;
            $kategori = $conn->query("SELECT * FROM ketegori");
        ?>
            <div class="page-header"><h2>Kelola Alat</h2></div>
            
            <div class="card">
                <div class="card-header"><h3><?= $edit ? 'Edit' : 'Tambah' ?> Alat</h3></div>
                <form method="POST">
                    <input type="hidden" name="id" value="<?= $edit['id_alat'] ?? '' ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nama Alat</label>
                            <input type="text" name="nama" class="form-control" value="<?= $edit['nama_alat'] ?? '' ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Kategori</label>
                            <select name="id_kategori" class="form-control" required>
                                <?php while ($k = $kategori->fetch_assoc()): ?>
                                <option value="<?= $k['id_kategori'] ?>" <?= ($edit['id_kategori']??'')==$k['id_kategori']?'selected':'' ?>><?= htmlspecialchars($k['nama_kategori']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Stok</label>
                            <input type="number" name="stok" class="form-control" value="<?= $edit['stok'] ?? '' ?>" required min="0">
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" name="simpan_alat" class="btn btn-primary">Simpan</button>
                        <?php if ($edit): ?><a href="?page=alat" class="btn btn-danger">Batal</a><?php endif; ?>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header"><h3>Daftar Alat</h3></div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>ID</th><th>Nama Alat</th><th>Kategori</th><th>Stok</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php 
                            $q = $conn->query("SELECT a.*, k.nama_kategori 
                                              FROM alat a 
                                              LEFT JOIN ketegori k ON a.id_kategori=k.id_kategori 
                                              ORDER BY a.id_alat DESC");
                            while ($r = $q->fetch_assoc()):
                            ?>
                            <tr>
                                <td><?= $r['id_alat'] ?></td>
                                <td><?= htmlspecialchars($r['nama_alat']) ?></td>
                                <td><?= htmlspecialchars($r['nama_kategori'] ?? 'Tanpa Kategori') ?></td>
                                <td><?= $r['stok'] ?></td>
                                <td>
                                    <a href="?page=alat&edit=<?= $r['id_alat'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="?page=alat&hapus_alat=<?= $r['id_alat'] ?>" onclick="return confirm('Hapus alat ini?')" class="btn btn-danger btn-sm">Hapus</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        
        <?php 
        // ==================== PETUGAS: PERSETUJUAN ====================
        // NAMA TABEL: pemijaman 
        elseif ($page == 'pinjam' && $role == 'petugas'):
        ?>
            <div class="page-header"><h2>Persetujuan Peminjaman</h2></div>
            
            <div class="card">
                <div class="card-header"><h3>Menunggu Persetujuan (Pending)</h3></div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Tanggal</th><th>Peminjam</th><th>Alat</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php 
                            $q = $conn->query("SELECT p.*, u.username as peminjam, a.nama_alat 
                                              FROM pemijaman p 
                                              JOIN users u ON p.id_user=u.id_user 
                                              JOIN alat a ON p.id_alat=a.id_alat 
                                              WHERE p.status='pending'");
                            if ($q->num_rows == 0): 
                            ?>
                            <tr><td colspan="4" style="text-align:center;color:#7f8c8d;">Tidak ada data</td></tr>
                            <?php else:
                                while ($r = $q->fetch_assoc()): 
                            ?>
                            <tr>
                                <td><?= $r['tgl_pinjam'] ?></td>
                                <td><?= htmlspecialchars($r['peminjam']) ?></td>
                                <td><?= htmlspecialchars($r['nama_alat']) ?></td>
                                <td>
                                    <a href="?page=pinjam&setuju=<?= $r['id_pinjam'] ?>" onclick="return confirm('Setujui peminjaman ini?')" class="btn btn-success btn-sm">Setuju</a>
                                </td>
                            </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        
        <?php 
        // ==================== PETUGAS: PENGEMBALIAN ====================
        elseif ($page == 'kembali' && $role == 'petugas'):
        ?>
            <div class="page-header"><h2>Pengembalian Alat</h2></div>
            
            <div class="card">
                <div class="card-header"><h3>Alat yang Sedang Dipinjam (Disetujui)</h3></div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>ID</th><th>Peminjam</th><th>Alat</th><th>Tgl Pinjam</th><th>Batas Kembali</th><th>Denda</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php 
                            $q = $conn->query("SELECT p.*, u.username as peminjam, a.nama_alat 
                                              FROM pemijaman p 
                                              JOIN users u ON p.id_user=u.id_user 
                                              JOIN alat a ON p.id_alat=a.id_alat 
                                              WHERE p.status='disetujui'");
                            if ($q->num_rows == 0): 
                            ?>
                            <tr><td colspan="7" style="text-align:center;color:#7f8c8d;">Tidak ada data</td></tr>
                            <?php else:
                                while ($r = $q->fetch_assoc()):
                                    // Hitung denda sementara untuk ditampilkan
                                    $terlambat = 0;
                                    if ($r['tgl_kembali']) {
                                        $terlambat = max(0, strtotime(date('Y-m-d')) - strtotime($r['tgl_kembali']));
                                        $terlambat = floor($terlambat / (60 * 60 * 24));
                                    }
                                    $denda_tampil = $terlambat * 2.000;
                            ?>
                            <tr>
                                <td><?= $r['id_pinjam'] ?></td>
                                <td><?= htmlspecialchars($r['peminjam']) ?></td>
                                <td><?= htmlspecialchars($r['nama_alat']) ?></td>
                                <td><?= $r['tgl_pinjam'] ?></td>
                                <td><?= $r['tgl_kembali'] ?? '-' ?></td>
                                <td>Rp <?= number_format($denda_tampil) ?> (estimasi)</td>
                                <td>
                                    <a href="?page=kembali&kembali=<?= $r['id_pinjam'] ?>" onclick="return confirm('Proses pengembalian?')" class="btn btn-primary btn-sm">Kembalikan</a>
                                </td>
                            </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        
        <?php 
        // ==================== PETUGAS LAPORAN ====================
        elseif ($page == 'laporan' && $role == 'petugas'):
            // Filter
            $tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-01');
            $tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-d');
            $filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : '';
            
            $where = "WHERE p.tgl_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir'";
            if ($filter_status != '') {
                $where .= " AND p.status='$filter_status'";
            }
            
            // Statistik
            $total_pinjam = $conn->query("SELECT COUNT(*) as c FROM pemijaman p $where")->fetch_assoc()['c'];
            $total_denda = $conn->query("SELECT SUM(denda) as c FROM pemijaman p $where")->fetch_assoc()['c'] ?? 0;
        ?>
            <div class="page-header">
                <h2>Laporan Peminjaman</h2>
            </div>
            
            <!-- Filter Form -->
            <div class="card no-print">
                <div class="card-header"><h3>Filter Laporan</h3></div>
                <form method="GET" class="inline-form">
                    <input type="hidden" name="page" value="laporan">
                    <div class="form-group">
                        <label>Dari Tanggal</label>
                        <input type="date" name="tgl_awal" class="form-control" value="<?= $tgl_awal ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Sampai Tanggal</label>
                        <input type="date" name="tgl_akhir" class="form-control" value="<?= $tgl_akhir ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="filter_status" class="form-control">
                            <option value="">Semua</option>
                            <option value="pending" <?= $filter_status=='pending'?'selected':'' ?>>Pending</option>
                            <option value="disetujui" <?= $filter_status=='disetujui'?'selected':'' ?>>Disetujui</option>
                            <option value="dikembalikan" <?= $filter_status=='dikembalikan'?'selected':'' ?>>Dikembalikan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary">Tampilkan</button>
                        <button type="button" onclick="window.print()" class="btn btn-secondary">Cetak</button>
                    </div>
                </form>
            </div>
            
            <!-- Ringkasan -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h4>Total Peminjaman</h4>
                    <div class="number"><?= $total_pinjam ?></div>
                </div>
                <div class="stat-card success">
                    <h4>Total Denda</h4>
                    <div class="number">Rp <?= number_format($total_denda) ?></div>
                </div>
            </div>
            
            <!-- Tabel Detail -->
            <div class="card">
                <div class="card-header"><h3>Detail Laporan</h3></div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Peminjam</th>
                                <th>Alat</th>
                                <th>Status</th>
                                <th>Denda</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $q = $conn->query("SELECT p.*, u.username as peminjam, a.nama_alat 
                                              FROM pemijaman p 
                                              JOIN users u ON p.id_user=u.id_user 
                                              JOIN alat a ON p.id_alat=a.id_alat 
                                              $where 
                                              ORDER BY p.tgl_pinjam DESC");
                            $no = 1;
                            if ($q->num_rows == 0):
                            ?>
                            <tr><td colspan="6" style="text-align:center;color:#7f8c8d;">Tidak ada data</td></tr>
                            <?php 
                            else:
                                while ($r = $q->fetch_assoc()):
                                    $badge = match($r['status']) {
                                        'pending' => 'badge-warning',
                                        'disetujui' => 'badge-primary',
                                        'dikembalikan' => 'badge-success',
                                        default => 'badge-secondary'
                                    };
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= $r['tgl_pinjam'] ?></td>
                                <td><?= htmlspecialchars($r['peminjam']) ?></td>
                                <td><?= htmlspecialchars($r['nama_alat']) ?></td>
                                <td><span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span></td>
                                <td>Rp <?= number_format($r['denda']) ?></td>
                            </tr>
                            <?php 
                                endwhile;
                            endif;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        
        <?php 
        // ==================== PEMINJAM: KATALOG ====================
        // Hitung tersedia: stok - yang sedang dipinjam
        elseif ($page == 'catalog' && $role == 'peminjam'):
        ?>
            <div class="page-header"><h2>Katalog Alat Tersedia, Jika telat mengembalikan alat DENDA 2.000/hari!!</h2></div>
            
            <div class="card">
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Nama Alat</th><th>Kategori</th><th>Stok Total</th><th>Tersedia</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php 
                            // Subquery untuk hitung yang sedang dipinjam per alat
                            $q = $conn->query("SELECT a.*, k.nama_kategori,
                                              (SELECT COUNT(*) FROM pemijaman 
                                               WHERE id_alat=a.id_alat AND status='disetujui') as dipinjam
                                              FROM alat a 
                                              LEFT JOIN ketegori k ON a.id_kategori=k.id_kategori");
                            while ($r = $q->fetch_assoc()):
                                $tersedia = $r['stok'] - $r['dipinjam'];
                                if ($tersedia < 0) $tersedia = 0;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($r['nama_alat']) ?></td>
                                <td><?= htmlspecialchars($r['nama_kategori'] ?? '-') ?></td>
                                <td><?= $r['stok'] ?></td>
                                <td>
                                    <?php if ($tersedia > 0): ?>
                                        <span class="badge badge-success"><?= $tersedia ?> unit</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Habis</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($tersedia > 0): ?>
                                    <form method="POST" class="inline-form">
                                        <input type="hidden" name="id_alat" value="<?= $r['id_alat'] ?>">
                                        <input type="date" name="tgl_pinjam" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" class="form-control" style="width:150px;">
                                        <button type="submit" name="pinjam" class="btn btn-primary btn-sm">Pinjam</button>
                                    </form>
                                    <?php else: ?>
                                        <span style="color:#95a5a6;">Tidak tersedia</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        
        <?php 
        // ==================== PEMINJAM: RIWAYAT ====================
        elseif ($page == 'riwayat' && $role == 'peminjam'):
        ?>
            <div class="page-header"><h2>Riwayat Peminjaman Saya</h2></div>
            
            <div class="card">
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Alat</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Status</th><th>Denda</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php 
                            $q = $conn->query("SELECT p.*, a.nama_alat 
                                              FROM pemijaman p 
                                              JOIN alat a ON p.id_alat=a.id_alat 
                                              WHERE p.id_user=$user_id 
                                              ORDER BY p.id_pinjam DESC");
                            while ($r = $q->fetch_assoc()):
                                $badge = match($r['status']) {
                                    'pending' => 'badge-warning',
                                    'disetujui' => 'badge-primary',
                                    'dikembalikan' => 'badge-success',
                                    default => 'badge-secondary'
                                };
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($r['nama_alat']) ?></td>
                                <td><?= $r['tgl_pinjam'] ?></td>
                                <td><?= $r['tgl_kembali'] ?? '-' ?></td>
                                <td><span class="badge <?= $badge ?>"><?= ucfirst($r['status']) ?></span></td>
                                <td>Rp <?= number_format($r['denda']) ?></td>
                                <td>
                                    <!-- TAMBAHAN: Tombol Kembalikan untuk status disetujui -->
                                    <?php if ($r['status'] == 'disetujui'): ?>
                                        <a href="?page=riwayat&kembalikan=<?= $r['id_pinjam'] ?>" onclick="return confirm('Yakin ingin mengembalikan alat ini?')" class="btn btn-success btn-sm">Kembalikan</a>
                                    <?php elseif ($r['status'] == 'pending'): ?>
                                        <span style="color:#7f8c8d;font-size:12px;">Menunggu</span>
                                    <?php else: ?>
                                        <span style="color:#7f8c8d;font-size:12px;">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        
        <?php else: ?>
            <div class="card" style="text-align:center;padding:50px;">
                <h2 style="color:#e74c3c;margin-bottom:15px;">404</h2>
                <p>Halaman tidak ditemukan atau Anda tidak memiliki akses.</p>
                <a href="?page=dashboard" class="btn btn-primary mt-3">Kembali ke Dashboard</a>
            </div>
        <?php endif; ?>
        
    </div>
</div>
<?php endif; ?>

</body>
</html>