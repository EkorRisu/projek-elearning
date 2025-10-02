<?php
session_start();

// Lindungi halaman ini, hanya untuk guru
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'guru') {
    header("Location: ../auth/login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Kelas Baru</title>
    <link rel="stylesheet" href="../../public/css/style.css">
    <style>
        /* Anda bisa menggunakan CSS yang sama dari halaman lain atau custom */
        body { font-family: sans-serif; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 2rem auto; padding: 2rem; background: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 1.5rem; }
        .input-group { margin-bottom: 1rem; }
        .input-group label { display: block; margin-bottom: 5px; }
        .input-group input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { width: 100%; padding: 10px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Formulir Kelas Baru</h2>
        <form action="../../controllers/KelasController.php?action=create" method="POST">
            <div class="input-group">
                <label for="nama_kelas">Nama Kelas</label>
                <input type="text" id="nama_kelas" name="nama_kelas" placeholder="Contoh: Pemrograman Web XI RPL" required>
            </div>
            <button type="submit">Buat Kelas</button>
        </form>
        <p style="text-align: center; margin-top: 1rem;"><a href="../../dashboard.php">Kembali ke Dashboard</a></p>
    </div>
</body>
</html>