<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /views/auth/login.php");
    exit();
}
$kelas_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Verifikasi Akses
$has_access = false;
if ($user_role == 'guru') {
    $stmt = $pdo->prepare("SELECT id FROM kelas WHERE id = ? AND guru_id = ?");
    $stmt->execute([$kelas_id, $user_id]);
    if ($stmt->fetch()) $has_access = true;
} elseif ($user_role == 'siswa') {
    $stmt = $pdo->prepare("SELECT id FROM kelas_siswa WHERE kelas_id = ? AND siswa_id = ?");
    $stmt->execute([$kelas_id, $user_id]);
    if ($stmt->fetch()) $has_access = true;
}
if (!$has_access) die("Akses Ditolak.");

// Ambil data kelas, materi, dan tugas
$stmt_kelas = $pdo->prepare("SELECT k.nama_kelas, u.nama AS nama_guru FROM kelas k JOIN users u ON k.guru_id = u.id WHERE k.id = ?");
$stmt_kelas->execute([$kelas_id]);
$kelas = $stmt_kelas->fetch();

$stmt_materi = $pdo->prepare("SELECT * FROM materi WHERE kelas_id = ? ORDER BY created_at DESC");
$stmt_materi->execute([$kelas_id]);
$daftar_materi = $stmt_materi->fetchAll();

$stmt_tugas = $pdo->prepare("SELECT * FROM tugas WHERE kelas_id = ? ORDER BY deadline DESC");
$stmt_tugas->execute([$kelas_id]);
$daftar_tugas = $stmt_tugas->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Detail Kelas: <?php echo htmlspecialchars($kelas['nama_kelas']); ?></title>
    <style>
        body {
            font-family: sans-serif;
            background-color: #f4f4f4;
            margin: 0;
        }

        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 8px;
        }

        .header {
            border-bottom: 2px solid #eee;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }

        .content-section {
            margin-top: 2rem;
        }

        .content-list {
            list-style: none;
            padding: 0;
        }

        .content-list li {
            background: #f9f9f9;
            border: 1px solid #ddd;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 5px;
        }

        .btn {
            display: inline-block;
            padding: 10px 15px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-right: 10px;
        }

        .btn-green {
            background-color: #28a745;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1><?php echo htmlspecialchars($kelas['nama_kelas']); ?></h1>
            <p>Guru: <?php echo htmlspecialchars($kelas['nama_guru']); ?></p>
            <a href="/dashboard.php">Kembali ke Dashboard</a>
        </div>

        <?php if ($user_role == 'guru'): ?>
            <div class="teacher-actions">
                <a href="../materi/create_materi.php?kelas_id=<?php echo $kelas_id; ?>" class="btn">Upload Materi Baru</a>
                <a href="../tugas/create_tugas.php?kelas_id=<?php echo $kelas_id; ?>" class="btn btn-green">Buat Tugas Baru</a>
            </div>
        <?php endif; ?>

        <div class="content-section">
            <h2>Materi Pembelajaran</h2>
            <?php if ($daftar_materi): ?>
                <ul class="content-list">
                    <?php foreach ($daftar_materi as $materi): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($materi['judul']); ?></strong><br>
                            <small>Diunggah: <?php echo date('d M Y', strtotime($materi['created_at'])); ?></small>
                            <div style="margin-top: 10px;">
                                <?php
                                // 1. Dapatkan ekstensi file dalam huruf kecil
                                $file_extension = strtolower(pathinfo($materi['nama_file'], PATHINFO_EXTENSION));

                                // 2. Buat daftar ekstensi gambar yang diizinkan
                                $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

                                // 3. Cek apakah ekstensi file ada di dalam daftar gambar
                                if (in_array($file_extension, $image_extensions)):
                                ?>
                                    <img src="/public/uploads/materi/<?php echo htmlspecialchars($materi['nama_file']); ?>"
                                        alt="<?php echo htmlspecialchars($materi['judul']); ?>"
                                        style="max-width: 100%; height: auto; border-radius: 5px; border: 1px solid #eee;">

                                <?php else: ?>
                                    <a href="/public/uploads/materi/<?php echo htmlspecialchars($materi['nama_file']); ?>" download>
                                        Unduh Materi (Tipe: <?php echo $file_extension; ?>)
                                    </a>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Belum ada materi yang diunggah.</p>
            <?php endif; ?>
        </div>
        <div class="content-section">
            <h2>Tugas</h2>
            <?php if ($daftar_tugas): ?>
                <ul class="content-list">
                    <?php foreach ($daftar_tugas as $tugas): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($tugas['judul']); ?></strong>
                            <p><?php echo nl2br(htmlspecialchars($tugas['deskripsi'])); ?></p>
                            <small style="color:red;">Deadline: <?php echo date('d M Y, H:i', strtotime($tugas['deadline'])); ?></small><br>
                            <a href="../tugas/show.php?id=<?php echo $tugas['id']; ?>">Lihat & Kumpulkan</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Belum ada tugas yang diberikan.</p>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>