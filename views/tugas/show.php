<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /views/auth/login.php");
    exit();
}
$tugas_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Ambil detail tugas
$stmt_tugas = $pdo->prepare("SELECT * FROM tugas WHERE id = ?");
$stmt_tugas->execute([$tugas_id]);
$tugas = $stmt_tugas->fetch();
if (!$tugas) die("Tugas tidak ditemukan.");
$kelas_id = $tugas['kelas_id'];

// Logika untuk siswa dan guru
$pengumpulan_siswa = null;
$daftar_pengumpulan = [];
if ($user_role == 'siswa') {
    $stmt = $pdo->prepare("SELECT * FROM pengumpulan WHERE tugas_id = ? AND siswa_id = ?");
    $stmt->execute([$tugas_id, $user_id]);
    $pengumpulan_siswa = $stmt->fetch();
} elseif ($user_role == 'guru') {
    $stmt = $pdo->prepare("SELECT p.*, u.nama AS nama_siswa FROM pengumpulan p JOIN users u ON p.siswa_id = u.id WHERE p.tugas_id = ?");
    $stmt->execute([$tugas_id]);
    $daftar_pengumpulan = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Detail Tugas</title>
    <style>
        body { font-family: sans-serif; background-color: #f4f4f4; }
        .container { max-width: 800px; margin: 2rem auto; padding: 2rem; background: white; border-radius: 8px; }
        .header { border-bottom: 2px solid #eee; padding-bottom: 1rem; margin-bottom: 2rem; }
        table { width:100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding:8px; border:1px solid #ddd; text-align:left; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?php echo htmlspecialchars($tugas['judul']); ?></h1>
            <p><?php echo nl2br(htmlspecialchars($tugas['deskripsi'])); ?></p>
            <p style="color:red;"><strong>Deadline: <?php echo date('d M Y, H:i', strtotime($tugas['deadline'])); ?></strong></p>
            <a href="../kelas/show.php?id=<?php echo $kelas_id; ?>">Kembali ke Kelas</a>
        </div>

        <?php if ($user_role == 'siswa'): ?>
            <div>
                <h3>Status Pengumpulan</h3>
                <?php if ($pengumpulan_siswa): ?>
                    <p style="color:green;">Anda sudah mengumpulkan tugas.</p>
                    <p>File: <a href="/public/uploads/jawaban_siswa/<?php echo htmlspecialchars($pengumpulan_siswa['nama_file']); ?>" download><?php echo htmlspecialchars($pengumpulan_siswa['nama_file']); ?></a></p>
                    <p><b>Nilai:</b> <?php echo $pengumpulan_siswa['nilai'] ?? 'Belum dinilai'; ?></p>
                <?php else: ?>
                    <p style="color:orange;">Anda belum mengumpulkan tugas ini.</p>
                <?php endif; ?>
                <h3 style="margin-top: 2rem;">Upload Jawaban Anda</h3>
                <form action="../../controllers/TugasController.php?action=submit" method="POST" enctype="multipart/form-data">
                    <input type="file" name="file_jawaban" required>
                    <input type="hidden" name="tugas_id" value="<?php echo $tugas_id; ?>">
                    <button type="submit"><?php echo $pengumpulan_siswa ? 'Kirim Ulang Jawaban' : 'Kirim Jawaban'; ?></button>
                </form>
            </div>
        <?php elseif ($user_role == 'guru'): ?>
            <div>
                <h3>Daftar Pengumpulan Siswa</h3>
                <?php if ($daftar_pengumpulan): ?>
                    <table>
                        <tr><th>Nama Siswa</th><th>File Jawaban</th><th>Nilai</th><th>Aksi</th></tr>
                        <?php foreach ($daftar_pengumpulan as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['nama_siswa']); ?></td>
                            <td><a href="/public/uploads/jawaban_siswa/<?php echo htmlspecialchars($p['nama_file']); ?>" download>Unduh</a></td>
                            <form action="../../controllers/TugasController.php?action=grade" method="POST">
                                <td><input type="number" name="nilai" value="<?php echo htmlspecialchars($p['nilai'] ?? ''); ?>" style="width: 60px;"></td>
                                <td>
                                    <input type="hidden" name="pengumpulan_id" value="<?php echo $p['id']; ?>">
                                    <input type="hidden" name="tugas_id" value="<?php echo $tugas_id; ?>">
                                    <button type="submit">Simpan Nilai</button>
                                </td>
                            </form>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p>Belum ada siswa yang mengumpulkan tugas.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>