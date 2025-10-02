<?php
session_start();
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
    <title>Buat Tugas Baru</title>
    <style>
        body { font-family: sans-serif; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 2rem auto; padding: 2rem; background: white; border-radius: 8px; }
        h2 { text-align: center; margin-bottom: 1.5rem; }
        .input-group { margin-bottom: 1rem; }
        label { display: block; margin-bottom: 5px; }
        input, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;}
        textarea { resize: vertical; min-height: 100px; }
        button { width: 100%; padding: 10px; background-color: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Formulir Tugas Baru</h2>
        <form action="../../controllers/TugasController.php?action=create" method="POST">
            <div class="input-group">
                <label for="judul">Judul Tugas</label>
                <input type="text" id="judul" name="judul" required>
            </div>
            <div class="input-group">
                <label for="deskripsi">Deskripsi Tugas</label>
                <textarea id="deskripsi" name="deskripsi"></textarea>
            </div>
            <div class="input-group">
                <label for="deadline">Deadline</label>
                <input type="datetime-local" id="deadline" name="deadline" required>
            </div>
            <input type="hidden" name="kelas_id" value="<?php echo htmlspecialchars($kelas_id); ?>">
            <button type="submit">Buat Tugas</button>
        </form>
        <p style="text-align: center; margin-top: 1rem;"><a href="../kelas/show.php?id=<?php echo htmlspecialchars($kelas_id); ?>">Batal & Kembali</a></p>
    </div>
</body>
</html>