<?php
session_start();
require_once '../../config/database.php';

// Memastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: /views/auth/login.php");
    exit();
}

$kelas_id = $_GET['id'] ?? 0;
if (!$kelas_id) {
    die("ID Kelas tidak valid.");
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Verifikasi akses pengguna ke kelas
$has_access = false;
if ($user_role == 'guru') {
    $stmt = $pdo->prepare("SELECT id FROM kelas WHERE id = ? AND guru_id = ?");
    $stmt->execute([$kelas_id, $user_id]);
    if ($stmt->fetch()) $has_access = true;
} elseif ($user_role == 'siswa') {
    $stmt = $pdo->prepare("SELECT ks.id FROM kelas_siswa ks WHERE ks.kelas_id = ? AND ks.siswa_id = ?");
    $stmt->execute([$kelas_id, $user_id]);
    if ($stmt->fetch()) $has_access = true;
}
if (!$has_access) die("Akses Ditolak.");

// Mengambil data detail kelas
$stmt_kelas = $pdo->prepare("SELECT k.nama_kelas, u.nama AS nama_guru FROM kelas k JOIN users u ON k.guru_id = u.id WHERE k.id = ?");
$stmt_kelas->execute([$kelas_id]);
$kelas = $stmt_kelas->fetch();
if (!$kelas) {
    die("Kelas tidak ditemukan.");
}

// Mengambil data materi (diurutkan berdasarkan ID terbaru untuk notifikasi)
$stmt_materi = $pdo->prepare("SELECT * FROM materi WHERE kelas_id = ? ORDER BY id DESC");
$stmt_materi->execute([$kelas_id]);
$daftar_materi = $stmt_materi->fetchAll();

// Mengambil data tugas (diurutkan berdasarkan ID terbaru untuk notifikasi)
$stmt_tugas = $pdo->prepare("SELECT * FROM tugas WHERE kelas_id = ? ORDER BY id DESC");
$stmt_tugas->execute([$kelas_id]);
$daftar_tugas = $stmt_tugas->fetchAll();

// Dapatkan ID konten terakhir untuk notifikasi JavaScript
$latest_task_id = !empty($daftar_tugas) ? $daftar_tugas[0]['id'] : 0;
$latest_material_id = !empty($daftar_materi) ? $daftar_materi[0]['id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Kelas: <?php echo htmlspecialchars($kelas['nama_kelas']); ?></title>
    <style>
        :root {
            --primary-color: #007bff; --primary-hover: #0056b3; --success-color: #28a745;
            --danger-color: #dc3545; --light-bg: #f8f9fa; --dark-text: #343a40;
            --secondary-text: #6c757d; --border-color: #dee2e6; --shadow: 0 4px 8px rgba(0,0,0,0.08);
        }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background-color: var(--light-bg); margin: 0; color: var(--dark-text); }
        .container { max-width: 900px; margin: 2rem auto; padding: 0 1rem; }
        .alert { padding: 1rem; margin-bottom: 1.5rem; border-radius: 5px; border: 1px solid transparent; }
        .alert-success { color: #155724; background-color: #d4edda; border-color: #c3e6cb; }
        .page-header { background: #ffffff; padding: 2rem; border-radius: 8px; box-shadow: var(--shadow); margin-bottom: 2rem; border-left: 5px solid var(--primary-color); }
        .page-header h1, .page-header p { margin: 0; }
        .page-header h1 { margin-bottom: 0.5rem; }
        .back-link { display: inline-block; margin-top: 1rem; color: var(--primary-color); text-decoration: none; font-weight: 500; }
        .teacher-actions { margin-bottom: 2rem; display: flex; gap: 1rem; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 10px 15px; background-color: var(--primary-color); color: white; text-decoration: none; border-radius: 5px; border: none; cursor: pointer; transition: background-color 0.3s; }
        .btn-green { background-color: var(--success-color); }
        .tabs-container { background: #ffffff; border-radius: 8px; box-shadow: var(--shadow); overflow: hidden; }
        .tab-buttons { display: flex; background-color: #f1f1f1; }
        .tab-button { flex: 1; padding: 1rem; border: none; background-color: transparent; cursor: pointer; font-size: 1.1rem; font-weight: 500; color: var(--secondary-text); transition: all 0.3s; border-bottom: 3px solid transparent; }
        .tab-button.active { color: var(--primary-color); border-bottom: 3px solid var(--primary-color); }
        .tab-content { display: none; padding: 1.5rem; }
        .tab-content.active { display: block; }
        .item-card { border: 1px solid var(--border-color); border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem; }
        .item-card h3 { margin: 0 0 0.5rem 0; }
        .item-card .meta { font-size: 0.9rem; color: var(--secondary-text); margin-bottom: 1rem; }
        .item-card .meta strong { color: var(--danger-color); }
        .item-card p { white-space: pre-wrap; }
        .materi-preview img { max-width: 400px; width: 100%; height: auto; border-radius: 5px; margin-top: 1rem; border: 1px solid var(--border-color); cursor: pointer; transition: transform 0.2s ease-in-out; }
        .materi-download { display: flex; align-items: center; gap: 10px; margin-top: 1rem; }
        .materi-download a { color: var(--primary-color); text-decoration: none; font-weight: 500; }
        .modal { display: none; position: fixed; z-index: 1000; padding-top: 50px; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.9); }
        .modal-content { margin: auto; display: block; max-width: 90%; max-height: 85vh; animation-name: zoom; animation-duration: 0.4s; }
        @keyframes zoom { from {transform: scale(0)} to {transform: scale(1)} }
        .modal-close { position: absolute; top: 15px; right: 35px; color: #f1f1f1; font-size: 40px; font-weight: bold; cursor: pointer; }
        .card-actions { margin-top: 1.5rem; border-top: 1px solid var(--border-color); padding-top: 1rem; display: flex; align-items: center; justify-content: flex-end; gap: 1rem; }
        .btn-delete { background-color: var(--danger-color); color: white; padding: 8px 15px; border-radius: 5px; border: none; cursor: pointer; font-size: 0.9rem; }
        .toast-notification { position: fixed; bottom: 20px; right: 20px; background-color: #28a745; color: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.2); z-index: 2000; opacity: 0; visibility: hidden; transform: translateY(20px); transition: all 0.4s ease-in-out; }
        .toast-notification.show { opacity: 1; visibility: visible; transform: translateY(0); }
        .toast-notification a { color: white; font-weight: bold; text-decoration: underline; margin-left: 10px; }
    </style>
</head>
<body>
    <div class="container">
        
        <?php if (isset($_GET['status'])): ?>
            <?php if ($_GET['status'] == 'materi_deleted_success'): ?>
                <div class="alert alert-success">Materi berhasil dihapus.</div>
            <?php elseif ($_GET['status'] == 'tugas_deleted_success'): ?>
                <div class="alert alert-success">Tugas berhasil dihapus.</div>
            <?php elseif ($_GET['status'] == 'task_created_success'): ?>
                <div class="alert alert-success">Tugas baru berhasil dibuat.</div>
            <?php elseif ($_GET['status'] == 'upload_success'): ?>
                <div class="alert alert-success">Materi baru berhasil diunggah.</div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="page-header">
            <h1><?php echo htmlspecialchars($kelas['nama_kelas']); ?></h1>
            <p>Guru: <?php echo htmlspecialchars($kelas['nama_guru']); ?></p>
            <a href="/dashboard.php" class="back-link">&larr; Kembali ke Dashboard</a>
        </div>

        <?php if ($user_role == 'guru'): ?>
        <div class="teacher-actions">
            <a href="../materi/create_materi.php?kelas_id=<?php echo $kelas_id; ?>" class="btn">Upload Materi Baru</a>
            <a href="../tugas/create_tugas.php?kelas_id=<?php echo $kelas_id; ?>" class="btn btn-green">Buat Tugas Baru</a>
        </div>
        <?php endif; ?>

        <div class="tabs-container">
            <div class="tab-buttons">
                <button class="tab-button active" data-tab="materi">Materi Pembelajaran</button>
                <button class="tab-button" data-tab="tugas">Tugas</button>
            </div>
            
            <div id="materi" class="tab-content active">
                <?php if ($daftar_materi): 
                    usort($daftar_materi, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
                ?>
                    <?php foreach ($daftar_materi as $materi): ?>
                        <div class="item-card">
                            <h3><?php echo htmlspecialchars($materi['judul']); ?></h3>
                            <div class="meta">Diunggah pada: <?php echo date('d M Y, H:i', strtotime($materi['created_at'])); ?></div>
                            
                            <?php if (!empty($materi['deskripsi'])): ?>
                                <p><?php echo nl2br(htmlspecialchars($materi['deskripsi'])); ?></p>
                            <?php endif; ?>

                            <?php
                                $file_extension = !empty($materi['path_file']) ? strtolower(pathinfo($materi['path_file'], PATHINFO_EXTENSION)) : '';
                                $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                            ?>
                            <?php if (!empty($materi['nama_file']) && in_array($file_extension, $image_extensions)): ?>
                                <div class="materi-preview">
                                    <img class="clickable-image" src="/public/uploads/materi/<?php echo htmlspecialchars($materi['nama_file']); ?>" alt="<?php echo htmlspecialchars($materi['judul']); ?>">
                                </div>
                            <?php elseif (!empty($materi['nama_file'])): ?>
                                <div class="materi-download">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path><polyline points="13 2 13 9 20 9"></polyline></svg>
                                    <a href="/public/uploads/materi/<?php echo htmlspecialchars($materi['nama_file']); ?>" download>Unduh Materi (Tipe: .<?php echo $file_extension; ?>)</a>
                                </div>
                            <?php endif; ?>

                            <?php if ($user_role == 'guru'): ?>
                                <div class="card-actions">
                                    <form action="../../controllers/MateriController.php?action=delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus materi ini?');">
                                        <input type="hidden" name="materi_id" value="<?php echo $materi['id']; ?>">
                                        <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Belum ada materi yang diunggah.</p>
                <?php endif; ?>
            </div>

            <div id="tugas" class="tab-content">
                <?php if ($daftar_tugas): 
                    usort($daftar_tugas, fn($a, $b) => strtotime($b['deadline']) - strtotime($a['deadline']));
                ?>
                    <?php foreach ($daftar_tugas as $tugas): ?>
                        <div class="item-card">
                            <h3><?php echo htmlspecialchars($tugas['judul']); ?></h3>
                            <div class="meta">Deadline: <strong><?php echo date('d M Y, H:i', strtotime($tugas['deadline'])); ?></strong></div>
                            <p><?php echo nl2br(htmlspecialchars($tugas['deskripsi'])); ?></p>
                            
                            <?php if (!empty($tugas['nama_file'])): ?>
                                <div class="materi-download">
                                     <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
                                    <a href="/public/uploads/tugas/<?php echo htmlspecialchars($tugas['nama_file']); ?>" download>Unduh Lampiran</a>
                                </div>
                            <?php endif; ?>

                            <div class="card-actions">
                                <a href="../tugas/show.php?id=<?php echo $tugas['id']; ?>" class="btn"><?php echo ($user_role == 'guru' ? 'Lihat Pengumpulan' : 'Kerjakan Tugas'); ?></a>
                                <?php if ($user_role == 'guru'): ?>
                                    <form action="../../controllers/TugasController.php?action=delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tugas ini?');">
                                        <input type="hidden" name="tugas_id" value="<?php echo $tugas['id']; ?>">
                                        <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Belum ada tugas yang diberikan.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div id="imageModal" class="modal">
        <span class="modal-close">&times;</span>
        <img class="modal-content" id="modalImage">
    </div>

    <div id="taskNotification" class="toast-notification">🔔 Ada tugas baru! <a href="javascript:location.reload();">Muat Ulang</a></div>
    <div id="materialNotification" class="toast-notification">📄 Materi baru telah diunggah! <a href="javascript:location.reload();">Muat Ulang</a></div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Logika untuk Tab
            const tabButtons = document.querySelectorAll('.tab-button');
            const tabContents = document.querySelectorAll('.tab-content');
            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabContents.forEach(content => content.classList.remove('active'));
                    button.classList.add('active');
                    document.getElementById(button.dataset.tab).classList.add('active');
                });
            });

            // Logika untuk Modal Gambar
            const modal = document.getElementById("imageModal");
            if (modal) {
                const modalImg = document.getElementById("modalImage");
                const images = document.querySelectorAll('.clickable-image');
                const closeBtn = modal.querySelector(".modal-close");
                images.forEach(img => {
                    img.onclick = function() {
                        modal.style.display = "block";
                        modalImg.src = this.src;
                    }
                });
                function closeModal() { modal.style.display = "none"; }
                if (closeBtn) closeBtn.onclick = closeModal;
                window.onclick = function(event) { if (event.target == modal) { closeModal(); } }
            }
            
            // Logika untuk Notifikasi Real-time (Hanya untuk Siswa)
            const currentUserRole = '<?php echo $user_role; ?>';
            if (currentUserRole === 'siswa') {
                let lastTaskId = <?php echo $latest_task_id; ?>;
                let lastMaterialId = <?php echo $latest_material_id; ?>;
                const kelasId = <?php echo $kelas_id; ?>;

                const showNotification = (elementId) => {
                    document.getElementById(elementId).classList.add('show');
                };

                const checkForUpdates = () => {
                    const url = `/api/check_updates.php?kelas_id=${kelasId}&last_task_id=${lastTaskId}&last_material_id=${lastMaterialId}`;
                    fetch(url)
                        .then(response => response.json())
                        .then(data => {
                            if (data) {
                                let updateFound = false;
                                if (data.new_task_count > 0) {
                                    showNotification('taskNotification');
                                    updateFound = true;
                                }
                                if (data.new_material_count > 0) {
                                    showNotification('materialNotification');
                                    updateFound = true;
                                }
                                if (updateFound) {
                                    clearInterval(pollingInterval);
                                }
                            }
                        })
                        .catch(error => console.error('Gagal mengecek update:', error));
                };
                const pollingInterval = setInterval(checkForUpdates, 10000);
            }
        });
    </script>
</body>
</html>