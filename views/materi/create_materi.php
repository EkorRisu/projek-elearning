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
    <title>Upload Materi Baru</title>
    <style>
        body { font-family: sans-serif; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 2rem auto; padding: 2rem; background: white; border-radius: 8px; }
        h2 { text-align: center; margin-bottom: 1.5rem; }
        .input-group { margin-bottom: 1rem; }
        label { display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;}
        button { width: 100%; padding: 10px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Formulir Materi Baru</h2>
        <form action="../../controllers/MateriController.php?action=create" method="POST" enctype="multipart/form-data">
            <div class="input-group">
                <label for="judul">Judul Materi</label>
                <input type="text" id="judul" name="judul" required>
            </div>
            <div class="input-group">
                <label for="file_materi">Pilih File</label>
                <input type="file" id="file_materi" name="file_materi" required>
            </div>
            <input type="hidden" name="kelas_id" value="<?php echo htmlspecialchars($kelas_id); ?>">
            <button type="submit">Upload Materi</button>
        </form>
        <p style="text-align: center; margin-top: 1rem;"><a href="../kelas/show.php?id=<?php echo htmlspecialchars($kelas_id); ?>">Batal & Kembali</a></p>
    </div>
</body>
</html>