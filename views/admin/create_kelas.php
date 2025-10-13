<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: /dashboard.php");
    exit();
}

// Ambil daftar guru untuk dropdown
$stmt_guru = $pdo->query("SELECT id, nama FROM users WHERE role = 'guru' ORDER BY nama ASC");
$gurus = $stmt_guru->fetchAll();

// Ambil daftar mapel untuk dropdown
$stmt_mapel = $pdo->query("SELECT * FROM mapel ORDER BY nama_mapel ASC");
$mapels = $stmt_mapel->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Buat Kelas Baru (Admin)</title>
    <style>
        /* Menggunakan style yang konsisten */
        :root {
            --primary-color: #007bff; --primary-hover: #0056b3; --light-bg: #f8f9fa;
            --dark-text: #343a40; --border-color: #dee2e6; --shadow: 0 4px 8px rgba(0,0,0,0.08);
        }
        body { font-family: -apple-system, sans-serif; background-color: #f8f9fa; }
        .container { max-width: 600px; margin: 2rem auto; padding: 2rem; background: white; border-radius: 8px; }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 5px; font-weight: 500;}
        input, select { width: 100%; padding: 10px; border: 1px solid #dee2e6; border-radius: 5px; box-sizing: border-box; font-size: 1rem; }
        button { width: 100%; padding: 12px; background-color: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 1.1rem; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Formulir Kelas Baru</h2>
        <form action="../../controllers/AdminController.php?action=create_kelas" method="POST">
            <div class="form-group">
                <label for="nama_kelas">Nama Kelas</label>
                <input type="text" id="nama_kelas" name="nama_kelas" placeholder="Contoh: Pemrograman Dasar X RPL 1" required>
            </div>
            <div class="form-group">
                <label for="guru_id">Pilih Guru Pengajar</label>
                <select id="guru_id" name="guru_id" required>
                    <option value="">-- Pilih Guru --</option>
                    <?php foreach ($gurus as $guru): ?>
                        <option value="<?php echo $guru['id']; ?>"><?php echo htmlspecialchars($guru['nama']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="mapel_id">Pilih Mata Pelajaran</label>
                <select id="mapel_id" name="mapel_id" required>
                    <option value="">-- Pilih Mapel --</option>
                    <?php foreach ($mapels as $mapel): ?>
                        <option value="<?php echo $mapel['id']; ?>"><?php echo htmlspecialchars($mapel['nama_mapel']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit">Buat Kelas</button>
        </form>
        <p style="text-align: center; margin-top: 1rem;"><a href="manage_kelas.php">Batal</a></p>
    </div>
</body>
</html>