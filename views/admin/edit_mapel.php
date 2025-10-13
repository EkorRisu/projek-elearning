<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: /dashboard.php");
    exit();
}

$mapel_id = $_GET['id'] ?? 0;
if (!$mapel_id) die("ID Mapel tidak valid.");

$stmt = $pdo->prepare("SELECT * FROM mapel WHERE id = ?");
$stmt->execute([$mapel_id]);
$mapel = $stmt->fetch();

if (!$mapel) die("Mapel tidak ditemukan.");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Mata Pelajaran</title>
    <style>
        /* Menggunakan style yang sama seperti form create_kelas */
        body { font-family: -apple-system, sans-serif; background-color: #f8f9fa; }
        .container { max-width: 600px; margin: 2rem auto; padding: 2rem; background: white; border-radius: 8px; }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 5px; font-weight: 500;}
        input { width: 100%; padding: 10px; border: 1px solid #dee2e6; border-radius: 5px; box-sizing: border-box; font-size: 1rem; }
        button { width: 100%; padding: 12px; background-color: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 1.1rem; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Edit Mata Pelajaran</h2>
        <form action="../../controllers/AdminController.php?action=update_mapel" method="POST">
            <input type="hidden" name="mapel_id" value="<?php echo $mapel['id']; ?>">
            <div class="form-group">
                <label for="nama_mapel">Nama Mata Pelajaran</label>
                <input type="text" id="nama_mapel" name="nama_mapel" value="<?php echo htmlspecialchars($mapel['nama_mapel']); ?>" required>
            </div>
            <button type="submit">Update Mapel</button>
        </form>
        <p style="text-align: center; margin-top: 1rem;"><a href="manage_kelas.php">Batal</a></p>
    </div>
</body>
</html>