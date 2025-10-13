<?php
session_start();
require_once '../../config/database.php';

// Lindungi halaman ini, hanya untuk guru
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
    header("Location: ../auth/login.php");
    exit();
}

// BARU: Ambil semua data mapel untuk dropdown
$stmt_mapel = $pdo->query("SELECT * FROM mapel ORDER BY nama_mapel ASC");
$mapels = $stmt_mapel->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Kelas Baru</title>
    <style>
        :root {
            --primary-color: #007bff; --primary-hover: #0056b3; --light-bg: #f8f9fa;
            --dark-text: #343a40; --border-color: #dee2e6; --shadow: 0 4px 8px rgba(0,0,0,0.08);
        }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background-color: var(--light-bg); margin: 0; color: var(--dark-text); display: flex; align-items: center; min-height: 100vh; }
        .container { max-width: 600px; width: 100%; margin: 2rem auto; padding: 2.5rem; background: white; border-radius: 8px; box-shadow: var(--shadow); box-sizing: border-box; }
        h2 { text-align: center; margin-top: 0; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-control { width: 100%; padding: 0.75rem; border: 1px solid var(--border-color); border-radius: 5px; font-size: 1rem; box-sizing: border-box; }
        .btn { width: 100%; padding: 12px; background-color: var(--primary-color); color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 1.1rem; font-weight: 500; }
        .back-link { display: block; text-align: center; margin-top: 1.5rem; color: var(--secondary-text); text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Formulir Kelas Baru</h2>
        <form action="../../controllers/KelasController.php?action=create" method="POST">
            <div class="form-group">
                <label for="nama_kelas">Nama Kelas</label>
                <input type="text" id="nama_kelas" name="nama_kelas" class="form-control" placeholder="Contoh: Pemrograman Web XI RPL" required>
            </div>

            <div class="form-group">
                <label for="mapel_id">Mata Pelajaran</label>
                <select id="mapel_id" name="mapel_id" class="form-control" required>
                    <option value="">-- Pilih Mata Pelajaran --</option>
                    <?php foreach ($mapels as $mapel): ?>
                        <option value="<?php echo $mapel['id']; ?>">
                            <?php echo htmlspecialchars($mapel['nama_mapel']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn">Buat Kelas</button>
        </form>
        <p style="text-align: center; margin-top: 1rem;"><a href="../../dashboard.php" class="back-link">Batal & Kembali</a></p>
    </div>
</body>
</html>