<?php
// AKTIFKAN INI JIKA MASIH ADA MASALAH
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

session_start();
// Memanggil koneksi dan model yang akan digunakan
require_once 'config/database.php';
require_once 'models/Kelas.php'; 

// Cek status login
if (!isset($_SESSION['user_id'])) {
    header("Location: views/auth/login.php");
    exit();
}

// Ambil data user dari session
$user_id = $_SESSION['user_id'];
$user_nama = $_SESSION['user_nama'];
$user_role = $_SESSION['user_role'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="public/css/style.css">
    <style>
        body { font-family: sans-serif; background-color: #f4f4f4; margin: 0; }
        .navbar { background-color: #333; color: white; padding: 1rem; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: white; text-decoration: none; padding: 0.5rem 1rem; }
        .navbar a:hover { background-color: #555; border-radius: 4px;}
        .container { max-width: 1000px; margin: 2rem auto; padding: 2rem; background: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .content-box { border: 1px solid #ddd; padding: 1.5rem; border-radius: 5px; margin-top: 1.5rem; }
        .btn { display: inline-block; padding: 10px 15px; background-color: #007bff; color: white; text-decoration: none; border-radius: 4px; }
        table { width:100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding:8px; border:1px solid #ddd; text-align:left; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        th { background-color:#f2f2f2; }
    </style>
</head>
<body>
    <div class="navbar">
        <div>
            <a href="/dashboard.php">E-Learning SMKN 21</a>
        </div>
        <div>
            <span>Halo, <?php echo htmlspecialchars($user_nama); ?>! (<?php echo htmlspecialchars($user_role); ?>)</span>
            <a href="controllers/AuthController.php?action=logout">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="welcome-message">
            <h2>Selamat Datang di Dashboard!</h2>
            <?php
            // Menampilkan notifikasi status
            if (isset($_GET['status'])) {
                $status = $_GET['status'];
                if ($status == 'class_created_success') echo "<p style='color:green;'>Kelas baru berhasil dibuat!</p>";
                if ($status == 'join_success') echo "<p style='color:green;'>Anda berhasil bergabung ke kelas!</p>";
                if ($status == 'join_failed_invalid_code') echo "<p style='color:red;'>Gagal: Kode kelas tidak ditemukan.</p>";
                if ($status == 'join_failed_already_enrolled') echo "<p style='color:orange;'>Info: Anda sudah terdaftar di kelas ini.</p>";
            }
            ?>
        </div>
        
        <?php if ($user_role == 'guru'): ?>
            <div class="content-box">
                <h3>Manajemen Kelas</h3>
                <a href="views/kelas/create.php" class="btn">Buat Kelas Baru</a>
            </div>
            <div class="content-box">
                <h3>Daftar Kelas yang Anda Ajar</h3>
                <?php
                $daftar_kelas = getKelasByGuru($pdo, $user_id);
                if ($daftar_kelas): ?>
                    <table>
                        <tr><th>Nama Kelas</th><th>Kode Kelas</th><th>Aksi</th></tr>
                        <?php foreach ($daftar_kelas as $kelas): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($kelas['nama_kelas']); ?></td>
                            <td><strong><?php echo htmlspecialchars($kelas['kode_kelas']); ?></strong></td>
                            <td><a href="views/kelas/show.php?id=<?php echo $kelas['id']; ?>">Lihat Detail</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p>Belum ada kelas yang dibuat.</p>
                <?php endif; ?>
            </div>

        <?php elseif ($user_role == 'siswa'): ?>
            <div class="content-box">
                <h3>Gabung Kelas</h3>
                <form action="controllers/KelasController.php?action=join" method="POST">
                    <input type="text" name="kode_kelas" placeholder="Masukkan Kode Kelas" required>
                    <button type="submit" class="btn">Gabung</button>
                </form>
            </div>
            <div class="content-box">
                <h3>Daftar Kelas yang Anda Ikuti</h3>
                <?php
                $daftar_kelas_diikuti = getJoinedKelasBySiswa($pdo, $user_id);
                if ($daftar_kelas_diikuti): ?>
                    <table>
                        <tr><th>Nama Kelas</th><th>Guru Pengajar</th><th>Aksi</th></tr>
                        <?php foreach ($daftar_kelas_diikuti as $kelas): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($kelas['nama_kelas']); ?></td>
                            <td><?php echo htmlspecialchars($kelas['nama_guru']); ?></td>
                            <td><a href="views/kelas/show.php?id=<?php echo $kelas['id']; ?>">Lihat Detail</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p>Anda belum bergabung ke kelas manapun.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>