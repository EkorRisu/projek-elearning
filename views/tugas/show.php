<?php
session_start();
require_once '../../config/database.php';

// ... (Seluruh kode PHP di bagian atas tetap SAMA, tidak perlu diubah) ...
if (!isset($_SESSION['user_id'])) {
    header("Location: /views/auth/login.php");
    exit();
}
$tugas_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$stmt_tugas = $pdo->prepare("SELECT * FROM tugas WHERE id = ?");
$stmt_tugas->execute([$tugas_id]);
$tugas = $stmt_tugas->fetch();
if (!$tugas) die("Tugas tidak ditemukan.");
$kelas_id = $tugas['kelas_id'];
$pengumpulan_siswa = null;
$daftar_pengumpulan = [];
if ($user_role == 'siswa') {
    $stmt = $pdo->prepare("SELECT * FROM pengumpulan WHERE tugas_id = ? AND siswa_id = ?");
    $stmt->execute([$tugas_id, $user_id]);
    $pengumpulan_siswa = $stmt->fetch();
} elseif ($user_role == 'guru') {
    $stmt = $pdo->prepare("SELECT p.*, u.nama AS nama_siswa FROM pengumpulan p JOIN users u ON p.siswa_id = u.id WHERE p.tugas_id = ? ORDER BY u.nama ASC");
    $stmt->execute([$tugas_id]);
    $daftar_pengumpulan = $stmt->fetchAll();
}

// Cek status deadline
$deadline_lewat = new DateTime() > new DateTime($tugas['deadline']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Tugas: <?php echo htmlspecialchars($tugas['judul']); ?></title>
    <style>
        /* Menggunakan tema yang konsisten dengan halaman lainnya */
        :root {
            --primary-color: #007bff;
            --primary-hover: #0056b3;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --light-bg: #f8f9fa;
            --dark-text: #343a40;
            --secondary-text: #6c757d;
            --border-color: #dee2e6;
            --shadow: 0 4px 8px rgba(0, 0, 0, 0.08);
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: var(--light-bg);
            margin: 0;
            color: var(--dark-text);
        }

        .container {
            max-width: 1100px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .page-header {
            background: #ffffff;
            padding: 1.5rem 2rem;
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            border-left: 5px solid var(--info-color);
        }

        .page-header h1,
        .page-header p {
            margin: 0;
        }

        .page-header h1 {
            margin-bottom: 0.5rem;
        }

        .page-header .meta {
            margin-top: 1rem;
        }

        .back-link {
            display: inline-block;
            margin-top: 1rem;
            text-decoration: none;
            color: var(--primary-color);
            font-weight: 500;
        }

        .card {
            background: #ffffff;
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 1.5rem 2rem;
            margin-top: 2rem;
        }

        .card h3 {
            margin-top: 0;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            font-size: 1rem;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .btn:hover {
            background-color: var(--primary-hover);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            font-size: 1rem;
            box-sizing: border-box;
        }

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .submission-detail {
            margin-bottom: 1.5rem;
        }

        .submission-detail h4 {
            margin: 0 0 0.5rem 0;
            color: var(--secondary-text);
            font-size: 0.9rem;
        }

        .submission-detail p,
        .submission-detail .nilai {
            margin: 0;
            font-size: 1.1rem;
        }

        .submission-detail .nilai strong {
            color: var(--success-color);
            font-size: 1.5rem;
        }

        .comment-box {
            background-color: var(--light-bg);
            border-left: 4px solid var(--primary-color);
            padding: 1rem;
            margin-top: 0.5rem;
            border-radius: 0 5px 5px 0;
            white-space: pre-wrap;
        }

        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }

        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
        }

        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        .submission-card {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .submission-card-header {
            background-color: var(--light-bg);
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            font-weight: bold;
        }

        .submission-card-body {
            padding: 1.5rem;
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
        }

        /* Layout Grid Responsif */
        .main-layout {
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
        }

        @media (min-width: 992px) {
            .main-layout {
                grid-template-columns: 2fr 1fr;
            }

            .submission-card-body {
                grid-template-columns: 1fr 1fr;
            }
        }

        .attachment-preview-container {
            margin-top: 0.5rem;
        }

        .download-link {
            display: block;
            /* Tampil di baris baru di bawah gambar */
            margin-top: 0.75rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--secondary-text);
            text-decoration: none;
        }

        .download-link:hover {
            color: var(--primary-color);
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="page-header">
            <h1><?php echo htmlspecialchars($tugas['judul']); ?></h1>
            <p><?php echo nl2br(htmlspecialchars($tugas['deskripsi'])); ?></p>

            <?php if (!empty($tugas['nama_file'])): ?>
                <div class="meta-item">
                    <strong>Lampiran:</strong>
                    <?php
                    $file_extension = strtolower(pathinfo($tugas['path_file'], PATHINFO_EXTENSION));
                    $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    ?>

                    <?php if (in_array($file_extension, $image_extensions)): ?>
                        <div class="attachment-preview-container">
                            <div class="materi-preview">
                                <img class="clickable-image" src="/public/uploads/tugas/<?php echo htmlspecialchars($tugas['nama_file']); ?>" alt="Lampiran Tugas" style="max-width: 300px;">
                            </div>

                            <a href="/public/uploads/tugas/<?php echo htmlspecialchars($tugas['nama_file']); ?>" download class="download-link">
                                Unduh Gambar
                            </a>
                        </div>
                    <?php else: ?>
                        <a href="/public/uploads/tugas/<?php echo htmlspecialchars($tugas['nama_file']); ?>" download class="attachment-link">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                            </svg>
                            <?php echo htmlspecialchars($tugas['nama_file']); ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <a href="../kelas/show.php?id=<?php echo $kelas_id; ?>" class="back-link">&larr; Kembali ke Kelas</a>
        </div>

        <?php if ($user_role == 'siswa'): ?>
            <div class="main-layout">
                <main>
                    <div class="card">
                        <h3>Status Pengumpulan Anda</h3>
                        <?php if ($pengumpulan_siswa): ?>
                            <div class="alert alert-success">Anda sudah mengumpulkan tugas ini pada <?php echo date('d M Y, H:i', strtotime($pengumpulan_siswa['dikumpulkan_pada'])); ?>.</div>
                            <div class="submission-detail">
                                <h4>Nilai:</h4>
                                <p class="nilai"><strong><?php echo isset($pengumpulan_siswa['nilai']) ? htmlspecialchars($pengumpulan_siswa['nilai']) : 'Belum dinilai'; ?></strong></p>
                            </div>
                            <hr>
                            <div class="submission-detail">
                                <h4>Komentar dari Guru:</h4>
                                <?php if (!empty($pengumpulan_siswa['komentar'])): ?>
                                    <div class="comment-box"><?php echo nl2br(htmlspecialchars($pengumpulan_siswa['komentar'])); ?></div>
                                <?php else: ?><p>Belum ada komentar.</p><?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">Anda belum mengumpulkan tugas ini.</div>
                        <?php endif; ?>
                    </div>

                    <?php if (isset($pengumpulan_siswa['nilai'])): ?>
                        <div class="card">
                            <div class="alert alert-info">Tugas sudah dinilai dan tidak dapat diubah atau dihapus lagi.</div>
                        </div>
                    <?php elseif ($deadline_lewat): ?>
                        <div class="card">
                            <div class="alert alert-danger">Tenggat waktu telah berakhir. Anda tidak dapat mengirim atau mengubah jawaban lagi.</div>
                        </div>
                    <?php else: ?>
                        <div class="card">
                            <h3><?php echo $pengumpulan_siswa ? 'Kirim Ulang Jawaban' : 'Kirim Jawaban'; ?></h3>
                            <p>Anda bisa mengetik jawaban, mengunggah file, atau keduanya.</p>
                            <form action="../../controllers/TugasController.php?action=submit" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="tugas_id" value="<?php echo $tugas_id; ?>">
                                <div class="form-group">
                                    <label for="jawaban_teks">Ketik Jawaban</label>
                                    <textarea id="jawaban_teks" name="jawaban_teks" class="form-control"><?php echo htmlspecialchars($pengumpulan_siswa['jawaban_teks'] ?? ''); ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label for="file_jawaban">Unggah File</label>
                                    <input type="file" id="file_jawaban" name="file_jawaban" class="form-control">
                                </div>
                                <button type="submit" class="btn"><?php echo $pengumpulan_siswa ? 'Kirim Ulang' : 'Kirim'; ?></button>
                            </form>

                            <?php if ($pengumpulan_siswa): ?>
                                <hr style="margin-top: 2rem;">
                                <form action="../../controllers/TugasController.php?action=delete_submission" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jawaban Anda?');">
                                    <input type="hidden" name="pengumpulan_id" value="<?php echo $pengumpulan_siswa['id']; ?>">
                                    <input type="hidden" name="tugas_id" value="<?php echo $tugas_id; ?>">
                                    <button type="submit" class="btn-delete" style="width: auto; font-size: 0.9rem; margin-top: 1rem;">Hapus Jawaban</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </main>

                <aside>
                    <?php if ($pengumpulan_siswa): ?>
                        <div class="card">
                            <h3>Jawaban Tersimpan</h3>
                            <div class="submission-detail">
                                <h4>Jawaban Teks:</h4>
                                <?php if (!empty($pengumpulan_siswa['jawaban_teks'])): ?>
                                    <p><?php echo nl2br(htmlspecialchars($pengumpulan_siswa['jawaban_teks'])); ?></p>
                                <?php else: ?><p><em>Tidak ada jawaban teks.</em></p><?php endif; ?>
                            </div>
                            <hr>
                            <div class="submission-detail">
                                <h4>File Terlampir:</h4>
                                <?php if (!empty($pengumpulan_siswa['nama_file'])): ?>
                                    <p><a href="/public/uploads/jawaban_siswa/<?php echo htmlspecialchars($pengumpulan_siswa['nama_file']); ?>" download><?php echo htmlspecialchars($pengumpulan_siswa['nama_file']); ?></a></p>
                                <?php else: ?><p><em>Tidak ada file terlampir.</em></p><?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </aside>
            </div>




        <?php elseif ($user_role == 'guru'): ?>
            <div class="card">
                <h3>Daftar Pengumpulan Siswa</h3>
                <?php if ($daftar_pengumpulan): ?>
                    <?php foreach ($daftar_pengumpulan as $p): ?>
                        <div class="submission-card">
                            <div class="submission-card-header"><?php echo htmlspecialchars($p['nama_siswa']); ?></div>
                            <div class="submission-card-body">
                                <div>
                                    <h5>Jawaban Siswa</h5>
                                    <?php if (!empty($p['jawaban_teks'])): ?>
                                        <div class="comment-box" style="border-left-color: var(--secondary-text);"><?php echo nl2br(htmlspecialchars($p['jawaban_teks'])); ?></div>
                                    <?php else: ?>
                                        <p><em>Tidak ada jawaban teks.</em></p>
                                    <?php endif; ?>
                                    <?php if (!empty($p['nama_file'])): ?>
                                        <p style="margin-top:1rem;"><a href="/public/uploads/jawaban_siswa/<?php echo htmlspecialchars($p['nama_file']); ?>" download>Unduh File Jawaban</a></p>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <form action="../../controllers/TugasController.php?action=grade" method="POST">
                                        <input type="hidden" name="pengumpulan_id" value="<?php echo $p['id']; ?>">
                                        <input type="hidden" name="tugas_id" value="<?php echo $tugas_id; ?>">
                                        <div class="form-group">
                                            <label for="nilai_<?php echo $p['id']; ?>">Beri Nilai (0-100)</label>
                                            <input type="number" id="nilai_<?php echo $p['id']; ?>" name="nilai" value="<?php echo htmlspecialchars($p['nilai'] ?? ''); ?>" class="form-control" style="max-width: 120px;">
                                        </div>
                                        <div class="form-group">
                                            <label for="komentar_<?php echo $p['id']; ?>">Beri Komentar/Feedback</label>
                                            <textarea id="komentar_<?php echo $p['id']; ?>" name="komentar" class="form-control"><?php echo htmlspecialchars($p['komentar'] ?? ''); ?></textarea>
                                        </div>
                                        <button type="submit" class="btn">Simpan Penilaian</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Belum ada siswa yang mengumpulkan tugas ini.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>