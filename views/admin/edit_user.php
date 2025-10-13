<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: /dashboard.php");
    exit();
}

$user_id_to_edit = $_GET['id'] ?? 0;
if (!$user_id_to_edit) {
    die("ID Pengguna tidak valid.");
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id_to_edit]);
$user = $stmt->fetch();

if (!$user) {
    die("Pengguna tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Pengguna</title>
    <style>
         /* ... (Gunakan CSS yang sama seperti create_user.php) ... */
    </style>
</head>
<body>
    <div class="container">
        <h2>Edit Data Pengguna</h2>
        <form action="../../controllers/AdminController.php?action=update_user" method="POST">
            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" value="<?php echo htmlspecialchars($user['nama']); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            <div class="form-group">
                <label for="role">Peran</label>
                <select id="role" name="role" required>
                    <option value="siswa" <?php if ($user['role'] == 'siswa') echo 'selected'; ?>>Siswa</option>
                    <option value="guru" <?php if ($user['role'] == 'guru') echo 'selected'; ?>>Guru</option>
                    <option value="admin" <?php if ($user['role'] == 'admin') echo 'selected'; ?>>Admin</option>
                </select>
            </div>
            <button type="submit">Update Data</button>
        </form>
        <p style="text-align: center; margin-top: 1rem;"><a href="manage_users.php">Batal</a></p>
    </div>
</body>
</html>