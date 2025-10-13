<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
    header("Location: /views/auth/login.php");
    exit();
}
$kelas_id = $_GET['kelas_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Tugas Baru</title>
    <style>
        :root {
            --primary-color: #007bff; --primary-hover: #0056b3; --success-color: #28a745;
            --light-bg: #f8f9fa; --dark-text: #343a40; --border-color: #dee2e6;
            --shadow: 0 4px 8px rgba(0,0,0,0.08);
        }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background-color: var(--light-bg); margin: 0; color: var(--dark-text); }
        .container { max-width: 700px; margin: 3rem auto; padding: 2rem; background: white; border-radius: 8px; box-shadow: var(--shadow); }
        h2 { text-align: center; margin-top: 0; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-control { width: 100%; padding: 0.75rem; border: 1px solid var(--border-color); border-radius: 5px; font-size: 1rem; box-sizing: border-box; }
        textarea.form-control { min-height: 120px; resize: vertical; }
        .btn-success { width: 100%; padding: 12px; background-color: var(--success-color); color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 1.1rem; font-weight: 500; }
        .back-link { display: block; text-align: center; margin-top: 1.5rem; color: var(--secondary-text); text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Formulir Tugas Baru</h2>
        
        <form action="../../controllers/TugasController.php?action=create" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="kelas_id" value="<?php echo htmlspecialchars($kelas_id); ?>">

            <div class="form-group">
                <label for="judul">Judul Tugas</label>
                <input type="text" id="judul" name="judul" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi Tugas (Opsional)</label>
                <textarea id="deskripsi" name="deskripsi" class="form-control"></textarea>
            </div>

            <div class="form-group">
                <label for="file_tugas">Lampiran File (Opsional)</label>
                <input type="file" id="file_tugas" name="file_tugas" class="form-control">
            </div>
            
            <div class="form-group">
                <label for="deadline">Deadline</label>
                <input type="datetime-local" id="deadline" name="deadline" class="form-control" required>
            </div>
            
            <button type="submit" class="btn-success">Buat Tugas</button>
        </form>
        <a href="../kelas/show.php?id=<?php echo htmlspecialchars($kelas_id); ?>" class="back-link">Batal & Kembali</a>
    </div>
</body>
</html>